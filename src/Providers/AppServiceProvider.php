<?php
/**
 * Core application service provider.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Providers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Console\CommandLoader;
use PaymentComeback\Core\ServiceProvider;
use PaymentComeback\Http\Kernel;
use PaymentComeback\Http\Router;
use PaymentComeback\Support\Config;
use PaymentComeback\Support\Facades\Facade;

/**
 * Registers the framework's core singletons and wires up facades.
 *
 * @since 1.0.0
 */
final class AppServiceProvider extends ServiceProvider {

	/**
	 * Register core bindings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		$this->app->singleton( Config::class );
		$this->app->singleton( Kernel::class );
		$this->app->singleton( Router::class );

		Facade::set_facade_application( $this->app );
	}

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		// No load_plugin_textdomain(): WordPress loads translations by slug and Plugin Check flags the call.

		if ( defined( 'WP_CLI' ) ) {
			$this->app->make( CommandLoader::class )->register();
		}
	}
}
