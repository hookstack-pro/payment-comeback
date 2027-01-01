<?php
/**
 * Order helpers.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support;

defined( 'ABSPATH' ) || exit;

use WC_Order;

/**
 * Reads orders without old copies.
 *
 * @since 1.0.0
 * @api
 */
final class Orders {

	/**
	 * Read an order from the database, not from a copy this request loaded earlier.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order id.
	 * @return WC_Order|null
	 */
	public static function fresh( int $order_id ): ?WC_Order {
		clean_post_cache( $order_id );

		$cache = 'Automattic\WooCommerce\Caches\OrderCache';

		if ( class_exists( $cache ) && function_exists( 'wc_get_container' ) ) {
			wc_get_container()->get( $cache )->remove( $order_id );
		}

		// Only the order tables have this method. The store class passes the call on, or ignores it.
		$clear = array( \WC_Data_Store::load( 'order' ), 'clear_cached_data' );

		if ( is_callable( $clear ) ) {
			$clear( array( $order_id ) );
		}

		$order = wc_get_order( $order_id );

		return $order instanceof WC_Order ? $order : null;
	}

	/**
	 * Whether the money of an order arrived, even when it was given back later.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order The order.
	 * @return bool
	 */
	public static function was_paid( WC_Order $order ): bool {
		return $order->is_paid() || ( $order->has_status( 'refunded' ) && null !== $order->get_date_paid() );
	}
}
