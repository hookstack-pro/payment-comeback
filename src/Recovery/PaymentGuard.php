<?php
/**
 * Keeps a renewal from being charged twice.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Exception;
use PaymentComeback\Data\Failures;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Subscriptions\Subscriptions;
use PaymentComeback\Support\Lock;
use PaymentComeback\Support\Orders;
use WC_Order;

/**
 * A retry and a payment of the customer for the same order never run at the same time.
 *
 * @since 1.0.0
 */
final class PaymentGuard {

	/**
	 * Lock between requests.
	 *
	 * @var Lock
	 */
	private $lock;

	/**
	 * Payments of the customer without a result.
	 *
	 * @var OpenPayments
	 */
	private $open_payments;

	/**
	 * The card from before a payment of the customer.
	 *
	 * @var SavedCard
	 */
	private $saved_card;

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Activity log.
	 *
	 * @var LogRepository
	 */
	private $logs;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Lock          $lock          Lock between requests.
	 * @param OpenPayments  $open_payments Payments of the customer without a result.
	 * @param SavedCard     $saved_card    The card from before a payment of the customer.
	 * @param Failures      $failures      Failed renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 * @param LogRepository $logs          Activity log.
	 */
	public function __construct( Lock $lock, OpenPayments $open_payments, SavedCard $saved_card, Failures $failures, Subscriptions $subscriptions, LogRepository $logs ) {
		$this->lock          = $lock;
		$this->open_payments = $open_payments;
		$this->saved_card    = $saved_card;
		$this->failures      = $failures;
		$this->subscriptions = $subscriptions;
		$this->logs          = $logs;
	}

	/**
	 * Add the listeners.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		// WooCommerce Subscriptions reads the order and charges it at 10.
		add_action( Subscriptions::RETRY_HOOK, array( $this, 'before_retry' ), 0 );
		add_action( Subscriptions::RETRY_HOOK, array( $this, 'after_retry' ), 999 );
		add_action( Subscriptions::OWNER_RETRY_HOOK, array( $this, 'before_retry_by_owner' ), 0 );
		add_action( Subscriptions::OWNER_RETRY_HOOK, array( $this, 'after_retry' ), 999 );

		add_action( 'woocommerce_before_pay_action', array( $this, 'on_pay_page' ), 5 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_checkout' ), 5, 3 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'on_block_checkout' ), 5, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_block_checkout' ), 5 );
	}

	/**
	 * Move a retry when the customer is paying now.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order Renewal order or its id.
	 * @return void
	 */
	public function before_retry( $order ): void {
		$order_id = $this->id( $order );
		$wait     = $this->take( $order_id );

		if ( $wait > 0 ) {
			$this->subscriptions->postpone_retry( $order_id, $wait );
			$this->logs->log( 'info', 'postponed', $this->why( $wait ), $order_id );
		}
	}

	/**
	 * Stop a retry the owner started on the order screen when the customer is paying now.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order Renewal order.
	 * @return void
	 */
	public function before_retry_by_owner( $order ): void {
		if ( ! $order instanceof WC_Order || ! $this->is_renewal( $order ) ) {
			return;
		}

		$wait = $this->take( (int) $order->get_id() );
		$now  = Orders::fresh( (int) $order->get_id() );

		// WooCommerce Subscriptions would charge the copy of the order that it read before the lock.
		if ( ! $now instanceof WC_Order || ! $now->needs_payment() ) {
			$this->subscriptions->skip_retry_by_owner();
		} elseif ( $wait > 0 ) {
			$this->subscriptions->skip_retry_by_owner();
			$order->add_order_note( $this->why( $wait ) );
		}
	}

	/**
	 * Take an order for a retry.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return int Seconds the retry must wait, or 0 when it can run.
	 */
	private function take( int $order_id ): int {
		if ( ! $this->lock->take( $order_id ) ) {
			return OpenPayments::WAIT;
		}

		$order = Orders::fresh( $order_id );

		$wait = $order instanceof WC_Order ? $this->open_payments->seconds_to_wait( $order ) : 0;

		if ( 0 === $wait && $order instanceof WC_Order && $order->needs_payment() ) {
			$this->saved_card->restore( $order );
		}

		return $wait;
	}

	/**
	 * Why a retry waits.
	 *
	 * @since 1.0.0
	 *
	 * @param int $wait Seconds.
	 * @return string
	 */
	private function why( int $wait ): string {
		return $wait > OpenPayments::WAIT
			? __( 'The customer sent a payment that has no result yet, so the next try waits. Look at your payment provider if this stays.', 'payment-comeback' )
			: __( 'The customer is paying now, so the next try waits 15 minutes.', 'payment-comeback' );
	}

	/**
	 * The retry is over.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order Renewal order or its id.
	 * @return void
	 */
	public function after_retry( $order ): void {
		$this->lock->give_back( $this->id( $order ) );
		$this->subscriptions->resume_retries();
	}

	/**
	 * The customer pays on the page for one order.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public function on_pay_page( $order ): void {
		if ( ! $order instanceof WC_Order || ! $this->is_renewal( $order ) ) {
			return;
		}

		$problem = $this->claim( (int) $order->get_id() );

		if ( '' === $problem ) {
			return;
		}

		$now = wc_get_order( $order->get_id() );

		if ( $now instanceof WC_Order && Orders::was_paid( $now ) ) {
			wp_safe_redirect( $now->get_checkout_order_received_url() );
			exit;
		}

		// WooCommerce takes no payment while there is an error.
		wc_add_notice( $problem, 'error' );
	}

	/**
	 * The customer pays on the classic checkout.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order_id Order id.
	 * @param mixed $posted   Form fields.
	 * @param mixed $order    Order.
	 * @return void
	 * @throws Exception When a retry runs now. WooCommerce shows the text to the customer.
	 */
	public function on_checkout( $order_id, $posted, $order ): void {
		$problem = $order instanceof WC_Order && $this->is_renewal( $order ) ? $this->claim( (int) $order->get_id() ) : '';

		if ( '' !== $problem ) {
			throw new Exception( esc_html( $problem ) );
		}
	}

	/**
	 * The customer pays on the block checkout.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order   Order.
	 * @param mixed $request Request. Changes of the form come as PUT, the payment as POST.
	 * @return void
	 * @throws RouteException When a retry runs now. WooCommerce shows the text to the customer.
	 */
	public function on_block_checkout( $order, $request = null ): void {
		if ( $request instanceof \WP_REST_Request && 'POST' !== $request->get_method() ) {
			return;
		}

		$problem = $order instanceof WC_Order && $this->is_renewal( $order ) ? $this->claim( (int) $order->get_id() ) : '';

		if ( '' === $problem ) {
			return;
		}

		throw new RouteException( 'payment_comeback_wait', esc_html( $problem ), 409 );
	}

	/**
	 * Take the order for a payment of the customer. The lock ends with the request.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return string What to tell the customer, or empty when the payment can go on.
	 */
	private function claim( int $order_id ): string {
		if ( ! $this->lock->take( $order_id ) ) {
			return __( 'We are trying your saved card right now. Please wait a minute.', 'payment-comeback' );
		}

		$order = Orders::fresh( $order_id );

		if ( ! $order instanceof WC_Order || ! $order->needs_payment() || $this->was_just_paid( $order ) ) {
			return __( 'This renewal needs no payment any more.', 'payment-comeback' );
		}

		$this->saved_card->remember( $order );
		$this->failures->change( $order_id, array( 'customer_tried_at' => gmdate( 'Y-m-d H:i:s' ) ) );

		return '';
	}

	/**
	 * Whether an order got its payment a moment ago, although a checkout that started earlier has set it back to pending.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private function was_just_paid( WC_Order $order ): bool {
		$paid_at = $order->get_date_paid();

		return null !== $paid_at && time() - $paid_at->getTimestamp() < OpenPayments::WAIT;
	}

	/**
	 * Whether an order is a renewal.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private function is_renewal( WC_Order $order ): bool {
		return $this->subscriptions->id_for_renewal( $order ) > 0;
	}

	/**
	 * The id of an order.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order Order or its id.
	 * @return int
	 */
	private function id( $order ): int {
		if ( $order instanceof WC_Order ) {
			return (int) $order->get_id();
		}

		return is_numeric( $order ) ? (int) $order : 0;
	}
}
