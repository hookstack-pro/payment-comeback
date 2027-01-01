<?php
/**
 * Every hook other code can use to extend the plugin.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\Application;
use WC_Order;

/**
 * Callers ask this class instead of calling `apply_filters()`, so an answer that does not fit
 * falls back to the plugin's own value.
 *
 * @since 1.0.0
 */
final class ExtensionPoints {

	/**
	 * Announce that the plugin has started.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app The application instance.
	 * @return void
	 */
	public static function loaded( Application $app ): void {
		/**
		 * Fires after Payment Comeback has started and all its services are ready.
		 *
		 * @since 1.0.0
		 *
		 * @param Application $app The application instance.
		 */
		do_action( 'payment_comeback_loaded', $app );
	}

	/**
	 * Decide which admin bundle loads.
	 *
	 * @since 1.0.0
	 *
	 * @param array{url: string, manifest: string} $bundle Base URL and Vite manifest path.
	 * @return array{url: string, manifest: string}
	 */
	public static function admin_asset_bundle( array $bundle ): array {
		/**
		 * Filters the build the admin screens load.
		 *
		 * @since 1.0.0
		 *
		 * @param array{url: string, manifest: string} $bundle Base URL and Vite manifest path.
		 */
		$answer = apply_filters( 'payment_comeback_admin_asset_bundle', $bundle );

		if ( ! is_array( $answer ) || ! isset( $answer['url'], $answer['manifest'] ) || ! is_string( $answer['url'] ) || ! is_string( $answer['manifest'] ) ) {
			return $bundle;
		}

		return array(
			'url'      => $answer['url'],
			'manifest' => $answer['manifest'],
		);
	}

	/**
	 * Decide what the admin app starts with.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $data Boot data.
	 * @return array<string, mixed>
	 */
	public static function admin_boot_data( array $data ): array {
		/**
		 * Filters the data handed to the admin app.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $data Boot data.
		 */
		$answer = apply_filters( 'payment_comeback_admin_boot_data', $data );

		// The app cannot start without its own keys, so a listener can only add to them.
		return is_array( $answer ) ? array_merge( $answer, $data ) : $data;
	}

	/**
	 * Decide the entries of the admin menu.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, array{0: string, 1: string}> $pages Page slug => title and app route.
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function admin_pages( array $pages ): array {
		/**
		 * Filters the entries of the admin menu.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, array{0: string, 1: string}> $pages Page slug => title and app route.
		 */
		$answer = apply_filters( 'payment_comeback_admin_pages', $pages );

		if ( ! is_array( $answer ) ) {
			return $pages;
		}

		$valid = array();

		foreach ( $answer as $slug => $page ) {
			if ( is_string( $slug ) && is_array( $page ) && isset( $page[0], $page[1] ) && is_string( $page[0] ) && is_string( $page[1] ) ) {
				$valid[ $slug ] = array( $page[0], $page[1] );
			}
		}

		return array() === $valid ? $pages : $valid;
	}

	/**
	 * Announce a renewal whose payment failed for the first time.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $order_id Renewal order.
	 * @param string $reason   Decline code, or empty.
	 * @return void
	 */
	public static function failure_opened( int $order_id, string $reason ): void {
		/**
		 * Fires when the payment of a renewal fails for the first time.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $order_id Renewal order.
		 * @param string $reason   Decline code, or empty when the reason is not known.
		 */
		do_action( 'payment_comeback_failure_opened', $order_id, $reason );
	}

	/**
	 * Announce another failed try.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $order_id Renewal order.
	 * @param string $reason   Decline code, or empty.
	 * @return void
	 */
	public static function failure_repeated( int $order_id, string $reason ): void {
		/**
		 * Fires when the payment of a renewal fails again.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $order_id Renewal order.
		 * @param string $reason   Decline code, or empty when the reason is not known.
		 */
		do_action( 'payment_comeback_failure_repeated', $order_id, $reason );
	}

	/**
	 * Announce the end of a failed renewal.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $order_id Renewal order.
	 * @param string $status   `won_back` or `lost`.
	 * @return void
	 */
	public static function failure_closed( int $order_id, string $status ): void {
		/**
		 * Fires when a failed renewal is paid, or can no longer be paid.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $order_id Renewal order.
		 * @param string $status   `won_back` or `lost`.
		 */
		do_action( 'payment_comeback_failure_closed', $order_id, $status );
	}

	/**
	 * Decide the decline code of a failed payment.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $code  Code the plugin found, or empty.
	 * @param WC_Order $order Renewal order.
	 * @return string
	 */
	public static function decline_code( string $code, WC_Order $order ): string {
		/**
		 * Filters the decline code of a failed payment, for payment methods the plugin does not know.
		 *
		 * Return only what the payment method said. Without an answer, return the value unchanged.
		 *
		 * @since 1.0.0
		 *
		 * @param string   $code  Code the plugin found, or empty.
		 * @param WC_Order $order Renewal order.
		 */
		$answer = apply_filters( 'payment_comeback_decline_code', $code, $order );

		return (string) substr( sanitize_key( is_string( $answer ) ? $answer : $code ), 0, 64 );
	}

	/**
	 * Decide whether an earlier payment of an order is still open.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $state `free`, `open`, or empty when the plugin cannot tell.
	 * @param WC_Order $order Renewal order.
	 * @return string
	 */
	public static function payment_state( string $state, WC_Order $order ): string {
		/**
		 * Filters whether an earlier payment of an order can still take money. While it can, no retry runs.
		 *
		 * Payment methods the plugin does not know can answer here. Without an answer, a retry waits for a day after the customer tried to pay.
		 *
		 * @since 1.0.0
		 *
		 * @param string   $state `free` when it cannot, `open` when it can or did, or empty when the plugin cannot tell.
		 * @param WC_Order $order Renewal order.
		 */
		$answer = apply_filters( 'payment_comeback_payment_state', $state, $order );

		return in_array( $answer, array( 'free', 'open', '' ), true ) ? $answer : $state;
	}

	/**
	 * Decide what brought a payment in.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source   `retry` or `other`.
	 * @param int    $order_id Renewal order.
	 * @return string
	 */
	public static function win_source( string $source, int $order_id ): string {
		/**
		 * Filters what brought the payment of a failed renewal in. Name a source only when it is proven.
		 *
		 * @since 1.0.0
		 *
		 * @param string $source   `retry` or `other`.
		 * @param int    $order_id Renewal order.
		 */
		$answer = apply_filters( 'payment_comeback_win_source', $source, $order_id );
		$answer = is_string( $answer ) ? (string) substr( sanitize_key( $answer ), 0, 20 ) : '';

		return '' !== $answer ? $answer : $source;
	}

	/**
	 * Decide one try after the owner's schedule was applied.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $rule     Rule of WooCommerce Subscriptions.
	 * @param int                  $number   Number of the try, from 0.
	 * @param int                  $order_id Renewal order.
	 * @return array<string, mixed> Empty for no more tries.
	 */
	public static function retry_rule( array $rule, int $number, int $order_id ): array {
		/**
		 * Filters one retry of a failed renewal.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $rule     Rule of WooCommerce Subscriptions. An empty array means no more tries.
		 * @param int                  $number   Number of the try, from 0.
		 * @param int                  $order_id Renewal order.
		 */
		$answer = apply_filters( 'payment_comeback_retry_rule', $rule, $number, $order_id );

		return is_array( $answer ) ? $answer : $rule;
	}

	/**
	 * Name what brought a payment in, for the list of failed payments.
	 *
	 * @since 1.0.0
	 *
	 * @param string $source Source of a payment, or empty.
	 * @return string
	 */
	public static function source_label( string $source ): string {
		$label = 'retry' === $source ? __( 'by a retry', 'payment-comeback' ) : '';

		/**
		 * Filters the name of a source, for example "by a retry". Return an empty text to show nothing.
		 *
		 * @since 1.0.0
		 *
		 * @param string $label  Name.
		 * @param string $source Source that `payment_comeback_win_source` gave.
		 */
		$answer = apply_filters( 'payment_comeback_source_label', $label, $source );

		return is_string( $answer ) ? $answer : $label;
	}
}
