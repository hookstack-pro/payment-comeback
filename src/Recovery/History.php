<?php
/**
 * Failed renewals from the time before the plugin was here.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Cron\Scheduler;
use PaymentComeback\Subscriptions\Subscriptions;
use WC_Order;

/**
 * Reads the last 90 days once, in small parts. It adds only renewals that are proven to have failed.
 *
 * @since 1.0.0
 */
final class History {

	/**
	 * Job hook.
	 *
	 * @var string
	 */
	public const HOOK = 'payment_comeback_import';

	/**
	 * Option with the state.
	 *
	 * @var string
	 */
	public const OPTION = 'payment_comeback_history';

	public const DAYS = 90;

	private const PER_RUN = 50;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Failed renewals.
	 *
	 * @var Cases
	 */
	private $cases;

	/**
	 * Job scheduler.
	 *
	 * @var Scheduler
	 */
	private $scheduler;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 * @param Cases         $cases         Failed renewals.
	 * @param Scheduler     $scheduler     Job scheduler.
	 */
	public function __construct( Subscriptions $subscriptions, Cases $cases, Scheduler $scheduler ) {
		$this->subscriptions = $subscriptions;
		$this->cases         = $cases;
		$this->scheduler     = $scheduler;
	}

	/**
	 * Start reading, when it was not done since the plugin was last turned on.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function start(): void {
		if ( false !== get_option( self::OPTION ) || ! $this->subscriptions->is_ready() ) {
			return;
		}

		$this->save( time(), 1, false );
		$this->scheduler->schedule_single( time(), self::HOOK );
	}

	/**
	 * Read again after a pause, because nothing was counted while the plugin was off.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Read one part.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run(): void {
		$state = $this->state();

		if ( $state['done'] || 0 === $state['since'] ) {
			return;
		}

		$order_ids = $this->subscriptions->renewal_orders( $state['since'] - self::DAYS * DAY_IN_SECONDS, $state['page'], self::PER_RUN );

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof WC_Order && ( $order->has_status( 'failed' ) || $this->subscriptions->count_retries( $order_id ) > 0 ) ) {
				$this->cases->add_from_history( $order );
			}
		}

		$done = count( $order_ids ) < self::PER_RUN;

		$this->save( $state['since'], $state['page'] + 1, $done );

		if ( ! $done ) {
			$this->scheduler->schedule_single( time() + 1, self::HOOK );
		}
	}

	/**
	 * How far it is.
	 *
	 * @since 1.0.0
	 *
	 * @return array{since: int, page: int, done: bool} `since`: from this moment on, every failed renewal is counted.
	 */
	public function state(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		return array(
			'since' => (int) ( $stored['since'] ?? 0 ),
			'page'  => max( 1, (int) ( $stored['page'] ?? 1 ) ),
			'done'  => ! empty( $stored['done'] ),
		);
	}

	/**
	 * Save how far it is.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $since Unix time.
	 * @param int  $page  Next page.
	 * @param bool $done  Whether everything was read.
	 * @return void
	 */
	private function save( int $since, int $page, bool $done ): void {
		update_option(
			self::OPTION,
			array(
				'since' => $since,
				'page'  => $page,
				'done'  => $done,
			),
			true
		);
	}
}
