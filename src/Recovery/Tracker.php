<?php
/**
 * Listens to renewals.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Subscriptions\Subscriptions;
use WC_Order;

/**
 * Turns the events of WooCommerce into calls to Cases.
 *
 * @since 1.0.0
 */
final class Tracker {

	/**
	 * Failed renewals.
	 *
	 * @var Cases
	 */
	private $cases;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Cases         $cases         Failed renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 */
	public function __construct( Cases $cases, Subscriptions $subscriptions ) {
		$this->cases         = $cases;
		$this->subscriptions = $subscriptions;
	}

	/**
	 * Add the listeners.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		// Before WooCommerce Subscriptions plans the next try at 10, because the plan depends on the reason.
		add_action( 'woocommerce_subscription_renewal_payment_failed', array( $this, 'on_failed' ), 5, 2 );

		add_action( 'woocommerce_subscriptions_before_payment_retry', array( $this, 'on_retry_start' ), 10, 2 );
		add_action( 'woocommerce_subscriptions_after_payment_retry', array( $this, 'on_retry_end' ) );

		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order' ), 20 );
		add_action( 'woocommerce_order_refunded', array( $this, 'on_order' ) );
		add_action( 'woocommerce_refund_deleted', array( $this, 'on_refund_deleted' ), 10, 2 );
		add_action( 'woocommerce_subscription_status_updated', array( $this, 'on_subscription' ), 20 );

		foreach ( array( 'woocommerce_trash_order', 'woocommerce_delete_order', 'woocommerce_untrash_order', 'trashed_post', 'deleted_post', 'untrashed_post' ) as $hook ) {
			add_action( $hook, array( $this, 'on_order' ), 20 );
		}
	}

	/**
	 * A renewal payment failed. An order that renews several subscriptions fires this once for each of them.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $subscription Subscription.
	 * @param mixed $order        Renewal order.
	 * @return void
	 */
	public function on_failed( $subscription, $order ): void {
		if ( $subscription instanceof WC_Order && $order instanceof WC_Order && $this->subscriptions->id_for_renewal( $order ) === (int) $subscription->get_id() ) {
			$this->cases->fail( $order );
		}
	}

	/**
	 * A retry starts.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $retry Retry.
	 * @param mixed $order Renewal order.
	 * @return void
	 */
	public function on_retry_start( $retry, $order ): void {
		$this->cases->set_retrying( $order instanceof WC_Order ? (int) $order->get_id() : 0 );
	}

	/**
	 * A retry ended.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function on_retry_end(): void {
		$this->cases->set_retrying( 0 );
	}

	/**
	 * An order changed.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $order_id Order id.
	 * @return void
	 */
	public function on_order( $order_id ): void {
		if ( is_numeric( $order_id ) ) {
			$this->cases->check( (int) $order_id );
		}
	}

	/**
	 * A refund was deleted.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $refund_id Refund id.
	 * @param mixed $order_id  Order id.
	 * @return void
	 */
	public function on_refund_deleted( $refund_id, $order_id ): void {
		$this->on_order( $order_id );
	}

	/**
	 * A subscription changed.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $subscription Subscription.
	 * @return void
	 */
	public function on_subscription( $subscription ): void {
		if ( $subscription instanceof WC_Order ) {
			$this->cases->check_open( (int) $subscription->get_id() );
		}
	}
}
