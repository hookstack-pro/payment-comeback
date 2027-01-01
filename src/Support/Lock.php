<?php
/**
 * A lock between two requests.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Uses the lock of the database, which ends by itself when a request ends or crashes.
 *
 * @since 1.0.0
 */
final class Lock {

	/**
	 * Take the lock of an order, without waiting for it.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order id.
	 * @return bool False when another request has it.
	 */
	public function take( int $order_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock cannot come from a cache.
		$answer = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', $this->name( $order_id ) ) );

		// Only "0" says that another request has it. Without an answer the database has no locks, and payments must go on.
		return '0' !== (string) $answer;
	}

	/**
	 * Give the lock of an order back.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function give_back( int $order_id ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a lock cannot come from a cache.
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->name( $order_id ) ) );
	}

	/**
	 * Lock names are shared by every site on the database server.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order id.
	 * @return string
	 */
	private function name( int $order_id ): string {
		global $wpdb;

		return 'payment_comeback_' . md5( $wpdb->dbname . '|' . $wpdb->prefix . '|' . $order_id );
	}
}
