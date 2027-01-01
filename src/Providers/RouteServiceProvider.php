<?php
/**
 * Route service provider.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Providers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\ServiceProvider;
use PaymentComeback\Http\Router;

/**
 * Loads the REST routes and registers them on `rest_api_init`.
 *
 * @since 1.0.0
 */
final class RouteServiceProvider extends ServiceProvider {

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action(
			'rest_api_init',
			function (): void {
				$router = $this->app->make( Router::class );
				$files  = glob( $this->app->routes_path() . '/*.php' );

				if ( false === $files ) {
					$files = array();
				}

				sort( $files );

				foreach ( $files as $route_file ) {
					if ( is_readable( $route_file ) ) {
						require $route_file;
					}
				}

				$router->register_routes();
			}
		);
	}
}
