<?php
/**
 * Core application service provider.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Providers;

defined( 'ABSPATH' ) || exit;

use RenewSteady\Console\CommandLoader;
use RenewSteady\Core\ServiceProvider;
use RenewSteady\Http\Kernel;
use RenewSteady\Http\Router;
use RenewSteady\Support\Config;
use RenewSteady\Support\Facades\Facade;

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
