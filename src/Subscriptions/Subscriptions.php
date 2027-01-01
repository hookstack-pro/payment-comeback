<?php
/**
 * The only place that talks to WooCommerce Subscriptions.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Subscriptions;

defined( 'ABSPATH' ) || exit;

use WC_Order;

/**
 * Answers questions about renewals in plain values, so no other class needs the classes of WooCommerce Subscriptions.
 *
 * @since 1.0.0
 * @api
 */
final class Subscriptions {

	/**
	 * Oldest supported version.
	 *
	 * @var string
	 */
	public const MIN_VERSION = '7.0.0';

	/**
	 * Runs one planned retry. Its argument is the renewal order.
	 *
	 * @var string
	 */
	public const RETRY_HOOK = 'woocommerce_scheduled_subscription_payment_retry';

	/**
	 * The owner retries a renewal on the order screen. Its argument is the renewal order.
	 *
	 * @var string
	 */
	public const OWNER_RETRY_HOOK = 'woocommerce_order_action_wcs_retry_renewal_payment';

	private const RETRY_HANDLER = 'WCS_Retry_Manager::maybe_retry_payment';
	private const RETRY_OPTION  = 'woocommerce_subscriptions_enable_retry';

	public const READY   = 'ready';
	public const MISSING = 'missing';
	public const OLD     = 'old';

	/**
	 * Whether WooCommerce Subscriptions can be used.
	 *
	 * @since 1.0.0
	 *
	 * @return string One of the constants of this class.
	 */
	public function status(): string {
		if ( ! class_exists( 'WC_Subscriptions' ) || ! function_exists( 'wcs_get_subscriptions_for_renewal_order' ) || ! class_exists( 'WCS_Retry_Manager' ) ) {
			return self::MISSING;
		}

		$version = \WC_Subscriptions::$version;

		return version_compare( (string) $version, self::MIN_VERSION, '>=' ) ? self::READY : self::OLD;
	}

	/**
	 * Whether WooCommerce Subscriptions can be used.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_ready(): bool {
		return self::READY === $this->status();
	}

	/**
	 * Whether this store is a copy of a live store, where no renewal may be charged and no customer may be written to.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_copy(): bool {
		return class_exists( 'WCS_Staging' ) && \WCS_Staging::is_duplicate_site();
	}

	/**
	 * The subscription a renewal order belongs to.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order.
	 * @return int 0 when the order is not a renewal.
	 */
	public function id_for_renewal( WC_Order $order ): int {
		$subscription = $this->for_renewal( $order );

		return null === $subscription ? 0 : (int) $subscription->get_id();
	}

	/**
	 * Whether the subscription of a renewal order can still go on when the order is paid.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return bool
	 */
	public function is_waiting_for( WC_Order $order ): bool {
		$subscription = $this->for_renewal( $order );

		return null !== $subscription && $subscription->has_status( array( 'on-hold', 'pending', 'active' ) );
	}

	/**
	 * Whether a renewal order may still be paid. WooCommerce Subscriptions asks the same: once a later renewal has made the subscription active again, this order is closed for the customer.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return bool
	 */
	public function can_be_paid( WC_Order $order ): bool {
		$subscription = $this->for_renewal( $order );

		return null !== $subscription && $subscription->has_status( array( 'on-hold', 'pending' ) );
	}

	/**
	 * Whether the store charges the renewals of this order's subscription by itself.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Renewal order.
	 * @return bool
	 */
	public function is_automatic( WC_Order $order ): bool {
		$subscription = $this->for_renewal( $order );

		return null !== $subscription && ! $subscription->is_manual();
	}

	/**
	 * Whether WooCommerce Subscriptions tries failed renewals again by itself.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function are_retries_on(): bool {
		return $this->is_ready() && \WCS_Retry_Manager::is_retry_enabled();
	}

	/**
	 * Turn the retries of WooCommerce Subscriptions on or off. It reads the option at the start of the next request.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $on New state.
	 * @return void
	 */
	public function turn_retries( bool $on ): void {
		update_option( self::RETRY_OPTION, $on ? 'yes' : 'no' );
	}

	/**
	 * Names of the payment methods in use whose failed renewals cannot be tried again.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, string>
	 */
	public function methods_without_retry(): array {
		$names = array();

		foreach ( $this->is_ready() ? WC()->payment_gateways()->payment_gateways() : array() as $gateway ) {
			$is_automatic = $gateway->supports( 'subscriptions' );

			if ( 'yes' !== $gateway->enabled || ( $is_automatic && $gateway->supports( 'subscription_date_changes' ) ) || ( ! $is_automatic && ! wcs_is_manual_renewal_enabled() ) ) {
				continue;
			}

			$names[] = wp_strip_all_tags( $gateway->get_method_title() );
		}

		return $names;
	}

	/**
	 * When the next try of a renewal order is due.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return string Moment in GMT, `Y-m-d H:i:s`, or empty when no try is planned.
	 */
	public function next_try( int $order_id ): string {
		$retry = $this->last_retry( $order_id );

		if ( null === $retry || 'pending' !== $retry->get_status() || ! $this->are_retries_on() ) {
			return '';
		}

		$subscriptions = wcs_get_subscriptions_for_renewal_order( $order_id );
		$first         = reset( $subscriptions );
		$time          = $first instanceof \WC_Subscription ? (int) $first->get_time( 'payment_retry' ) : 0;

		return $time > 0 ? gmdate( 'Y-m-d H:i:s', $time ) : '';
	}

	/**
	 * How many retries were planned for an order so far.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return int
	 */
	public function count_retries( int $order_id ): int {
		return $this->is_ready() ? (int) \WCS_Retry_Manager::store()->get_retry_count_for_order( $order_id ) : 0;
	}

	/**
	 * Whether the last retry of an order has not started yet.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return bool
	 */
	public function has_planned_retry( int $order_id ): bool {
		$retry = $this->last_retry( $order_id );

		return null !== $retry && 'pending' === $retry->get_status();
	}

	/**
	 * Whether the last retry of an order is the one that took the payment.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @param int $since    Unix time of the last payment of the customer. An older retry did not take the payment.
	 * @return bool
	 */
	public function did_retry_work( int $order_id, int $since = 0 ): bool {
		$retry = $this->last_retry( $order_id );

		return null !== $retry && 'complete' === $retry->get_status() && $retry->get_time() >= $since;
	}

	/**
	 * Move the planned try of an order, and keep WooCommerce Subscriptions from trying in this request.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @param int $seconds  Seconds from now.
	 * @return void
	 */
	public function postpone_retry( int $order_id, int $seconds ): void {
		remove_action( self::RETRY_HOOK, self::RETRY_HANDLER );

		foreach ( wcs_get_subscriptions_for_renewal_order( $order_id ) as $subscription ) {
			$subscription->update_dates( array( 'payment_retry' => gmdate( 'Y-m-d H:i:s', time() + $seconds ) ) );
		}
	}

	/**
	 * Keep WooCommerce Subscriptions from running a retry that the owner started in this request.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function skip_retry_by_owner(): void {
		remove_action( self::OWNER_RETRY_HOOK, array( 'WCS_Admin_Meta_Boxes', 'process_retry_renewal_payment_action_request' ) );
	}

	/**
	 * Let WooCommerce Subscriptions try again after `postpone_retry()`, because one process can run many retries.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function resume_retries(): void {
		if ( $this->are_retries_on() && false === has_action( self::RETRY_HOOK, self::RETRY_HANDLER ) ) {
			add_action( self::RETRY_HOOK, self::RETRY_HANDLER );
		}
	}

	/**
	 * Renewal orders made since a moment, oldest first.
	 *
	 * @since 1.0.0
	 *
	 * @param int $since    Unix time.
	 * @param int $page     Page, from 1.
	 * @param int $per_page Orders on a page.
	 * @return array<int, int> Order ids.
	 */
	public function renewal_orders( int $since, int $page, int $per_page ): array {
		if ( ! $this->is_ready() || ! function_exists( 'wcs_get_orders_with_meta_query' ) ) {
			return array();
		}

		$ids = wcs_get_orders_with_meta_query(
			array(
				'type'         => 'shop_order',
				'status'       => 'any',
				'return'       => 'ids',
				'date_created' => '>=' . $since,
				'orderby'      => 'ID',
				'order'        => 'ASC',
				'limit'        => $per_page,
				'paged'        => $page,
				'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- runs once, in small parts, in the background.
					array(
						'key'     => '_subscription_renewal',
						'compare' => 'EXISTS',
					),
				),
			)
		);

		return is_array( $ids ) ? array_values( array_map( 'intval', $ids ) ) : array();
	}

	/**
	 * Running subscriptions that are paid automatically with a saved card.
	 *
	 * @since 1.0.0
	 *
	 * @param \WC_Payment_Token $token Saved card.
	 * @return array<int, array{id: int, email: string, first_name: string, product: string, next_payment: int, url: string}>
	 */
	public function paid_with( \WC_Payment_Token $token ): array {
		$list = array();

		foreach ( $this->is_ready() && class_exists( 'WCS_Payment_Tokens' ) ? \WCS_Payment_Tokens::get_subscriptions_from_token( $token ) : array() as $subscription ) {
			if ( ! $subscription instanceof \WC_Subscription || ! $subscription->has_status( 'active' ) || $subscription->is_manual() ) {
				continue;
			}

			$list[] = array(
				'id'           => (int) $subscription->get_id(),
				'email'        => (string) $subscription->get_billing_email(),
				'first_name'   => (string) $subscription->get_billing_first_name(),
				'product'      => implode( ', ', array_map( static fn ( $item ): string => $item->get_name(), $subscription->get_items() ) ),
				'next_payment' => (int) $subscription->get_time( 'next_payment' ),
				'url'          => (string) $subscription->get_view_order_url(),
			);
		}

		return $list;
	}

	/**
	 * The last retry of an order.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return \WCS_Retry|null
	 */
	private function last_retry( int $order_id ) {
		$retry = $this->is_ready() ? \WCS_Retry_Manager::store()->get_last_retry_for_order( $order_id ) : null;

		return $retry instanceof \WCS_Retry ? $retry : null;
	}

	/**
	 * The first subscription of a renewal order.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order $order Order.
	 * @return \WC_Subscription|null
	 */
	public function for_renewal( WC_Order $order ) {
		if ( ! $this->is_ready() ) {
			return null;
		}

		$subscriptions = wcs_get_subscriptions_for_renewal_order( $order );
		$first         = reset( $subscriptions );

		return $first instanceof \WC_Subscription ? $first : null;
	}
}
