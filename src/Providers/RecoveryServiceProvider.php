<?php
/**
 * Recovery service provider.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Providers;

defined( 'ABSPATH' ) || exit;

use RenewSteady\Core\ServiceProvider;
use RenewSteady\Data\Failures;
use RenewSteady\Data\LogRepository;
use RenewSteady\Privacy\PersonalData;
use RenewSteady\Recovery\Cases;
use RenewSteady\Recovery\DeclineCodes;
use RenewSteady\Recovery\History;
use RenewSteady\Recovery\PaymentGuard;
use RenewSteady\Recovery\RetrySchedule;
use RenewSteady\Recovery\Tracker;
use RenewSteady\Subscriptions\Subscriptions;

/**
 * Starts everything that follows failed renewals.
 *
 * @since 1.0.0
 */
final class RecoveryServiceProvider extends ServiceProvider {

	/**
	 * Register bindings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		foreach ( array( Subscriptions::class, Failures::class, LogRepository::class, DeclineCodes::class, Cases::class ) as $shared ) {
			$this->app->singleton( $shared );
		}
	}

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		$this->app->make( DeclineCodes::class )->register();
		$this->app->make( Tracker::class )->register();
		$this->app->make( RetrySchedule::class )->register();
		$this->app->make( PaymentGuard::class )->register();
		$this->app->make( PersonalData::class )->register();

		add_action(
			History::HOOK,
			function (): void {
				$this->app->make( History::class )->run();
			}
		);

		add_action(
			'admin_init',
			function (): void {
				$this->app->make( History::class )->start();
			}
		);

		add_action(
			'renewsteady_activated',
			function (): void {
				$this->app->make( History::class )->forget();
			}
		);
	}
}
