<?php
/**
 * Finds a payment the customer sent that has no result yet.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Support\ExtensionPoints;
use Throwable;
use WC_Order;

/**
 * A retry next to such a payment could charge the customer twice, for example while the bank waits for a confirmation.
 *
 * @since 1.0.0
 */
final class OpenPayments {

	public const FREE = 'free';
	public const OPEN = 'open';

	/** A bank can take this long to confirm a payment the customer sent. */
	public const WAIT = 15 * MINUTE_IN_SECONDS;

	/** How long to wait for a payment that is not settled. */
	private const WAIT_OPEN = 6 * HOUR_IN_SECONDS;

	/** How long to wait when the payment method cannot tell what became of it. */
	private const WAIT_UNKNOWN = DAY_IN_SECONDS;

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Failures $failures Failed renewals.
	 */
	public function __construct( Failures $failures ) {
		$this->failures = $failures;
	}

	/**
	 * How long a retry must wait. Ask only while no payment of the customer can start.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return int Seconds, or 0 when nothing is open.
	 */
	public function seconds_to_wait( WC_Order $order ): int {
		$since = $this->seconds_since_customer( (int) $order->get_id() );

		if ( null !== $since && $since < self::WAIT ) {
			return self::WAIT;
		}

		$state = ExtensionPoints::payment_state( $this->ask_stripe( $order ), $order );

		if ( self::OPEN === $state ) {
			return self::WAIT_OPEN;
		}

		return self::FREE === $state || null === $since ? 0 : max( 0, self::WAIT_UNKNOWN - $since );
	}

	/**
	 * Seconds since the customer sent a payment that has not failed since then.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return int|null
	 */
	private function seconds_since_customer( int $order_id ): ?int {
		$case = $this->failures->find( $order_id );

		return null === $case || '' === $case['customer_tried_at'] ? null : time() - (int) strtotime( $case['customer_tried_at'] . ' UTC' );
	}

	/**
	 * Ask Stripe for the last payment of an order. One that still waits for the customer is cancelled, so it cannot be finished after the retry.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return string One of the constants of this class, or empty when it is not a Stripe order.
	 */
	private function ask_stripe( WC_Order $order ): string {
		$request = array( 'WC_Stripe_API', 'request' );

		if ( 0 !== strpos( (string) $order->get_payment_method(), 'stripe' ) || ! is_callable( $request ) ) {
			return '';
		}

		$id = $order->get_meta( '_stripe_intent_id' );

		if ( ! is_string( $id ) || 1 !== preg_match( '/^pi_\w+$/', $id ) ) {
			return self::FREE;
		}

		try {
			$payment = $request( array(), 'payment_intents/' . $id, 'GET' );
			$status  = $this->status( $payment );

			if ( in_array( $status, array( 'requires_action', 'requires_confirmation' ), true ) ) {
				$status = $this->status( $request( array( 'cancellation_reason' => 'abandoned' ), 'payment_intents/' . $id . '/cancel' ) );
			}
		} catch ( Throwable $error ) {
			return self::OPEN;
		}

		return in_array( $status, array( 'requires_payment_method', 'canceled', 'resource_missing' ), true ) ? self::FREE : self::OPEN;
	}

	/**
	 * Status of a payment, or the code of an error.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $answer Answer of Stripe.
	 * @return string
	 */
	private function status( $answer ): string {
		$error = is_object( $answer ) ? ( $answer->error ?? null ) : null;
		$text  = is_object( $error ) ? ( $error->code ?? '' ) : ( is_object( $answer ) ? ( $answer->status ?? '' ) : '' );

		return is_string( $text ) ? $text : '';
	}
}
