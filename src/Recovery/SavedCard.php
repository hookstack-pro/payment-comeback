<?php
/**
 * Keeps the card a subscription had before a payment that did not work.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Subscriptions\Subscriptions;
use Throwable;
use WC_Order;

/**
 * The Stripe plugin writes the customer's new card to the order before the payment, and to the subscription before the bank check. When the payment does not work, Stripe never saves that card, and every later try with it fails.
 *
 * @since 1.0.0
 */
final class SavedCard {

	private const CUSTOMER = '_stripe_customer_id';
	private const CARD     = '_stripe_source_id';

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
	 * @param Failures      $failures      Failed renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 * @param LogRepository $logs          Activity log.
	 */
	public function __construct( Failures $failures, Subscriptions $subscriptions, LogRepository $logs ) {
		$this->failures      = $failures;
		$this->subscriptions = $subscriptions;
		$this->logs          = $logs;
	}

	/**
	 * Remember the card of the subscription. Call it before a payment of the customer starts.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return void
	 */
	public function remember( WC_Order $order ): void {
		$case         = $this->failures->find( (int) $order->get_id() );
		$subscription = $this->subscriptions->for_renewal( $order );

		if ( null === $case || null === $subscription ) {
			return;
		}

		$now = $this->read( $subscription );

		// Both have the same card after an earlier payment that did not work, so it is not the card from before.
		if ( '' !== $case['saved_card'] && $now['card'] === $this->read( $order )['card'] ) {
			return;
		}

		$this->failures->change( (int) $order->get_id(), array( 'saved_card' => (string) wp_json_encode( $now ) ) );
	}

	/**
	 * Take away a card that Stripe never saved. Call it before a retry.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return void
	 */
	public function restore( WC_Order $order ): void {
		$case         = $this->failures->find( (int) $order->get_id() );
		$saved        = null === $case ? null : json_decode( $case['saved_card'], true );
		$subscription = $this->subscriptions->for_renewal( $order );

		if ( ! is_array( $saved ) || ! isset( $saved['gateway'], $saved['customer'], $saved['card'] ) || null === $subscription ) {
			return;
		}

		$now     = $this->read( $subscription );
		$changed = false;

		if ( $now !== $saved && $this->is_lost( $now ) ) {
			$this->write( $subscription, $saved );
			$now     = $saved;
			$changed = true;
		}

		$on_order = $this->read( $order );

		if ( $on_order !== $now && $this->is_lost( $on_order ) ) {
			$this->write( $order, $now );
			$changed = true;
		}

		if ( $changed ) {
			$this->logs->log( 'info', 'card', __( 'The new card of the customer did not work, so the next try uses the card from before.', 'payment-comeback' ), (int) $order->get_id() );
		}
	}

	/**
	 * How an order or a subscription is paid.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order or subscription.
	 * @return array{gateway: string, customer: string, card: string}
	 */
	private function read( WC_Order $order ): array {
		$customer = $order->get_meta( self::CUSTOMER );
		$card     = $order->get_meta( self::CARD );

		return array(
			'gateway'  => (string) $order->get_payment_method(),
			'customer' => is_string( $customer ) ? $customer : '',
			'card'     => is_string( $card ) ? $card : '',
		);
	}

	/**
	 * Change how an order or a subscription is paid.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order             $order Order or subscription.
	 * @param array<string, mixed> $card  What read() gave.
	 * @return void
	 */
	private function write( WC_Order $order, array $card ): void {
		foreach ( array(
			self::CUSTOMER => $card['customer'],
			self::CARD     => $card['card'],
		) as $key => $value ) {
			if ( '' === $value ) {
				$order->delete_meta_data( $key );
			} else {
				$order->update_meta_data( $key, $value );
			}
		}

		if ( $order->get_payment_method() !== $card['gateway'] ) {
			$order->set_payment_method( $card['gateway'] );
		}

		$order->save();
	}

	/**
	 * Whether Stripe says that a card does not belong to its customer. Without a clear answer nothing is changed.
	 *
	 * @since 1.0.0
	 *
	 * @param array{gateway: string, customer: string, card: string} $card What read() gave.
	 * @return bool
	 */
	private function is_lost( array $card ): bool {
		$request = array( 'WC_Stripe_API', 'request' );

		if ( 0 !== strpos( $card['gateway'], 'stripe' ) || 1 !== preg_match( '/^pm_\w+$/', $card['card'] ) || ! is_callable( $request ) ) {
			return false;
		}

		try {
			$answer = $request( array(), 'payment_methods/' . $card['card'], 'GET' );
		} catch ( Throwable $error ) {
			return false;
		}

		if ( ! is_object( $answer ) || ( $answer->id ?? '' ) !== $card['card'] || ! property_exists( $answer, 'customer' ) ) {
			return false;
		}

		return null === $answer->customer || ( is_string( $answer->customer ) && $answer->customer !== $card['customer'] );
	}
}
