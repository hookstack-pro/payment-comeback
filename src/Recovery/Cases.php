<?php
/**
 * The life of a failed renewal.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Subscriptions\Subscriptions;
use PaymentComeback\Support\ExtensionPoints;
use PaymentComeback\Support\Orders;
use WC_Order;

/**
 * Opens a failed renewal and closes it. The order itself is the only proof of what happened.
 *
 * @since 1.0.0
 */
final class Cases {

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
	 * Decline codes of this request.
	 *
	 * @var DeclineCodes
	 */
	private $codes;

	/**
	 * Activity log.
	 *
	 * @var LogRepository
	 */
	private $logs;

	/**
	 * Order whose retry runs in this process now, or 0.
	 *
	 * @var int
	 */
	private $retrying = 0;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Failures      $failures      Failed renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 * @param DeclineCodes  $codes         Decline codes of this request.
	 * @param LogRepository $logs          Activity log.
	 */
	public function __construct( Failures $failures, Subscriptions $subscriptions, DeclineCodes $codes, LogRepository $logs ) {
		$this->failures      = $failures;
		$this->subscriptions = $subscriptions;
		$this->codes         = $codes;
		$this->logs          = $logs;
	}

	/**
	 * Remember which order is being retried, so a payment that comes in now has a proven source.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order, or 0 when the retry ended.
	 * @return void
	 */
	public function set_retrying( int $order_id ): void {
		$this->retrying = $order_id;
	}

	/**
	 * A payment of a renewal order failed.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return void
	 */
	public function fail( WC_Order $order ): void {
		$order_id = (int) $order->get_id();
		$reason   = $this->codes->take( $order );
		$known    = $this->failures->find( $order_id );

		if ( null === $known && $this->open( $order, $reason, gmdate( 'Y-m-d H:i:s' ), false ) ) {
			$this->log_failure( $order_id, $reason );
			ExtensionPoints::failure_opened( $order_id, $reason );

			return;
		}

		if ( null !== $known && $this->is_told_again( $order, $known ) ) {
			return;
		}

		$this->failures->change(
			$order_id,
			array(
				'attempts'          => ( null === $known ? 0 : $known['attempts'] ) + 1,
				'reason'            => $reason,
				'status'            => Failures::OPEN,
				'source'            => '',
				'resolved_at'       => null,
				'customer_tried_at' => null,
			)
		);
		$this->log_failure( $order_id, $reason );
		ExtensionPoints::failure_repeated( $order_id, $reason );
	}

	/**
	 * Whether this is the last failure once more. Stripe also reports each failure by webhook, and the gateway then sets the order to failed again.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order                                         $order Renewal order.
	 * @param array{status: string, customer_tried_at: string} $known What is saved about it.
	 * @return bool
	 */
	private function is_told_again( WC_Order $order, array $known ): bool {
		return Failures::OPEN === $known['status']
			&& '' === $known['customer_tried_at']
			&& ! doing_action( 'woocommerce_scheduled_subscription_payment_' . $order->get_payment_method() )
			&& $this->subscriptions->has_planned_retry( (int) $order->get_id() );
	}

	/**
	 * Add a failed renewal from the time before the plugin was here. Nothing is announced, so nobody gets an email about it.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order that is proven to have failed.
	 * @return void
	 */
	public function add_from_history( WC_Order $order ): void {
		$created = $order->get_date_created();

		if ( null !== $this->failures->find( (int) $order->get_id() ) || null === $created ) {
			return;
		}

		if ( $this->open( $order, '', gmdate( 'Y-m-d H:i:s', $created->getTimestamp() ), true ) ) {
			$this->check( (int) $order->get_id(), false );
		}
	}

	/**
	 * Compare a failed renewal with its order, and close it when the order was paid or can no longer be paid.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $order_id Renewal order.
	 * @param bool $announce Whether to write to the log and tell other code.
	 * @return void
	 */
	public function check( int $order_id, bool $announce = true ): void {
		$case = $this->failures->find( $order_id );

		if ( null === $case || ! $this->subscriptions->is_ready() ) {
			return;
		}

		$order  = wc_get_order( $order_id );
		$order  = $order instanceof WC_Order ? $order : null;
		$status = $this->status( $order );

		if ( $order instanceof \WC_Order && Failures::WON_BACK === $status ) {
			$this->failures->change(
				$order_id,
				array(
					'amount'   => (float) $order->get_total(),
					'refunded' => (float) $order->get_total_refunded(),
				)
			);
		}

		if ( $status === $case['status'] ) {
			return;
		}

		if ( Failures::OPEN === $status ) {
			$this->failures->change(
				$order_id,
				array(
					'status'      => $status,
					'source'      => '',
					'resolved_at' => null,
				)
			);

			return;
		}

		$paid_at = $order instanceof \WC_Order && Failures::WON_BACK === $status ? $order->get_date_paid() : null;

		$this->failures->change(
			$order_id,
			array(
				'status'      => $status,
				'source'      => Failures::WON_BACK === $status ? $this->source( $order_id ) : '',
				'resolved_at' => gmdate( 'Y-m-d H:i:s', null === $paid_at ? time() : $paid_at->getTimestamp() ),
				'saved_card'  => '',
			)
		);

		if ( ! $announce ) {
			return;
		}

		if ( Failures::WON_BACK === $status ) {
			$this->logs->log( 'success', 'won_back', __( 'Payment won back.', 'payment-comeback' ), $order_id );
		} else {
			$this->logs->log( 'info', 'lost', __( 'Payment lost: the order or its subscription ended.', 'payment-comeback' ), $order_id );
		}

		ExtensionPoints::failure_closed( $order_id, $status );
	}

	/**
	 * Check every open failed renewal of a subscription, or of the whole store.
	 *
	 * @since 1.0.0
	 *
	 * @param int $subscription_id Subscription, or 0 for all.
	 * @return void
	 */
	public function check_open( int $subscription_id = 0 ): void {
		foreach ( $this->failures->open_orders( $subscription_id ) as $order_id ) {
			$this->check( $order_id );
		}
	}

	/**
	 * What the order says.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order|null $order Renewal order, or null when it was deleted.
	 * @return string One of the statuses of Failures.
	 */
	private function status( ?WC_Order $order ): string {
		if ( ! $order instanceof \WC_Order || $order->has_status( array( 'cancelled', 'trash' ) ) ) {
			return Failures::LOST;
		}

		if ( Orders::was_paid( $order ) ) {
			return Failures::WON_BACK;
		}

		return $this->subscriptions->is_waiting_for( $order ) ? Failures::OPEN : Failures::LOST;
	}

	/**
	 * What brought the payment in.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return string
	 */
	private function source( int $order_id ): string {
		$case     = $this->failures->find( $order_id );
		$tried_at = null === $case || '' === $case['customer_tried_at'] ? 0 : (int) strtotime( $case['customer_tried_at'] . ' UTC' );
		$by_retry = $order_id === $this->retrying || $this->subscriptions->did_retry_work( $order_id, $tried_at );

		return ExtensionPoints::win_source( $by_retry ? 'retry' : 'other', $order_id );
	}

	/**
	 * Add the row of a failed renewal.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order        Renewal order.
	 * @param string   $reason       Decline code, or empty.
	 * @param string   $failed_at    Moment in GMT.
	 * @param bool     $from_history Whether it failed before the plugin was here.
	 * @return bool
	 */
	private function open( WC_Order $order, string $reason, string $failed_at, bool $from_history ): bool {
		return $this->failures->add(
			array(
				'order_id'        => (int) $order->get_id(),
				'subscription_id' => $this->subscriptions->id_for_renewal( $order ),
				'customer_id'     => (int) $order->get_customer_id(),
				'amount'          => (float) $order->get_total(),
				'currency'        => (string) $order->get_currency(),
				'gateway'         => (string) $order->get_payment_method(),
				'reason'          => $reason,
				'attempts'        => $from_history ? max( 1, $this->subscriptions->count_retries( (int) $order->get_id() ) ) : 1,
				'status'          => Failures::OPEN,
				'from_history'    => $from_history ? 1 : 0,
				'failed_at'       => $failed_at,
			)
		);
	}

	/**
	 * Write a failed try to the log.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $order_id Renewal order.
	 * @param string $reason   Decline code, or empty.
	 * @return void
	 */
	private function log_failure( int $order_id, string $reason ): void {
		$this->logs->log(
			'warning',
			'failed',
			sprintf(
				/* translators: %s: why the payment failed, for example "Card expired". */
				__( 'Payment failed: %s.', 'payment-comeback' ),
				DeclineReason::label( $reason )
			),
			$order_id
		);
	}
}
