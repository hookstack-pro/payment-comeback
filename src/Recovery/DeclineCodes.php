<?php
/**
 * Decline codes from payment gateways.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Support\ExtensionPoints;
use Throwable;
use WC_Order;

/**
 * Catches the decline code while the payment fails, because the gateways do not store it.
 *
 * @since 1.0.0
 */
final class DeclineCodes {

	/**
	 * Codes seen in this request, by order.
	 *
	 * @var array<int, string>
	 */
	private $seen = array();

	/**
	 * Listen to WooCommerce Stripe Gateway.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wc_gateway_stripe_process_payment_error', array( $this, 'on_stripe_error' ), 1, 2 );
		add_action( 'wc_gateway_stripe_process_payment_authentication_required', array( $this, 'on_stripe_confirmation' ), 1 );
	}

	/**
	 * Read the code from the answer of Stripe, which the gateway puts into the error as text.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $error The error.
	 * @param mixed $order The order.
	 * @return void
	 */
	public function on_stripe_error( $error, $order ): void {
		if ( $error instanceof Throwable && $order instanceof WC_Order ) {
			$this->seen[ (int) $order->get_id() ] = $this->read_stripe( $error->getMessage() );
		}
	}

	/**
	 * The bank wants the customer to confirm the payment.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order The order.
	 * @return void
	 */
	public function on_stripe_confirmation( $order ): void {
		if ( $order instanceof WC_Order ) {
			$this->seen[ (int) $order->get_id() ] = 'authentication_required';
		}
	}

	/**
	 * The code of the last failed payment of an order in this request, or an empty text.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order The order.
	 * @return string
	 */
	public function take( WC_Order $order ): string {
		$code = $this->peek( $order );

		unset( $this->seen[ (int) $order->get_id() ] );

		return $code;
	}

	/**
	 * The same code, but kept for take().
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order The order.
	 * @return string
	 */
	public function peek( WC_Order $order ): string {
		return ExtensionPoints::decline_code( $this->seen[ (int) $order->get_id() ] ?? '', $order );
	}

	/**
	 * Find the most exact code in the text of a Stripe error.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text Error text.
	 * @return string
	 */
	private function read_stripe( string $text ): string {
		$codes = array();

		foreach ( array( 'advice_code', 'decline_code', 'code' ) as $name ) {
			$codes[ $name ] = 1 === preg_match( '/\[' . $name . '\] => ([a-z_]+)/', $text, $found ) ? $found[1] : '';
		}

		if ( 'do_not_try_again' === $codes['advice_code'] && ! DeclineReason::is_final( $codes['decline_code'] ) ) {
			return 'do_not_try_again';
		}

		if ( '' !== $codes['decline_code'] ) {
			return $codes['decline_code'];
		}

		return 'card_declined' === $codes['code'] ? '' : $codes['code'];
	}
}
