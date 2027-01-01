<?php
/**
 * Recovery service provider.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Providers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\ServiceProvider;
use PaymentComeback\Data\Failures;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Privacy\PersonalData;
use PaymentComeback\Recovery\Cases;
use PaymentComeback\Recovery\DeclineCodes;
use PaymentComeback\Recovery\History;
use PaymentComeback\Recovery\PaymentGuard;
use PaymentComeback\Recovery\RetrySchedule;
use PaymentComeback\Recovery\Tracker;
use PaymentComeback\Subscriptions\Subscriptions;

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
			'payment_comeback_activated',
			function (): void {
				$this->app->make( History::class )->forget();
			}
		);
	}
}
