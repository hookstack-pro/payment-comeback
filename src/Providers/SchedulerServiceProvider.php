<?php
/**
 * Scheduler service provider.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Providers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\ServiceProvider;
use PaymentComeback\Cron\Cleanup;
use PaymentComeback\Cron\Scheduler;
use PaymentComeback\Support\Requirements;

/**
 * Registers the background job handlers and keeps the recurring jobs scheduled.
 *
 * @since 1.0.0
 */
final class SchedulerServiceProvider extends ServiceProvider {

	/**
	 * Wire the job handlers.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action(
			Cleanup::HOOK,
			function (): void {
				$this->app->make( Cleanup::class )->run();
			}
		);

		add_action( 'init', array( $this, 'sync_schedule' ) );
		add_action( 'payment_comeback_activated', array( $this, 'sync_schedule' ) );
	}

	/**
	 * Schedule the recurring jobs, or clear them without WooCommerce.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function sync_schedule(): void {
		$scheduler = $this->app->make( Scheduler::class );

		if ( ! Requirements::has_woocommerce() ) {
			$scheduler->clear( Cleanup::HOOK );

			return;
		}

		$scheduler->ensure_recurring( Cleanup::HOOK, DAY_IN_SECONDS, 'daily' );
	}
}
