<?php
/**
 * Admin service provider.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Providers;

defined( 'ABSPATH' ) || exit;

use RenewSteady\Admin\Menu;
use RenewSteady\Admin\PluginLinks;
use RenewSteady\Core\ServiceProvider;

/**
 * Registers the admin menu that hosts the React dashboard.
 *
 * @since 1.0.0
 */
final class AdminServiceProvider extends ServiceProvider {

	/**
	 * Register bindings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		$this->app->singleton( Menu::class );
		$this->app->singleton( PluginLinks::class );
	}

	/**
	 * Boot the provider.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function boot(): void {
		$this->app->make( PluginLinks::class )->register();

		add_action(
			'admin_menu',
			function (): void {
				$this->app->make( Menu::class )->register();
			}
		);
	}
}
