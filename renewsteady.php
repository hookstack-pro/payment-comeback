<?php
/**
 * Plugin Name:       RenewSteady - Failed payment recovery for WooCommerce Subscriptions
 * Plugin URI:        https://hookstack.pro/
 * Description:       Turn on automatic retries for failed renewals and see how much money comes back.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Rishad Alam
 * Author URI:        https://profiles.wordpress.org/rishadbitcode/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       renewsteady
 * Domain Path:       /languages
 *
 * @package RenewSteady
 */

defined( 'ABSPATH' ) || exit;

define( 'RENEWSTEADY_VERSION', '1.0.0' );
define( 'RENEWSTEADY_FILE', __FILE__ );
define( 'RENEWSTEADY_PATH', plugin_dir_path( __FILE__ ) );
define( 'RENEWSTEADY_URL', plugin_dir_url( __FILE__ ) );

$renewsteady_autoloader = RENEWSTEADY_PATH . 'vendor/autoload.php';

if ( ! is_readable( $renewsteady_autoloader ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'RenewSteady is missing some of its files. Delete the plugin and install it again from the Plugins screen.', 'renewsteady' );
			echo '</p></div>';
		}
	);

	return;
}

require_once $renewsteady_autoloader;
require_once RENEWSTEADY_PATH . 'src/Support/helpers.php';

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', RENEWSTEADY_FILE, true );
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', RENEWSTEADY_FILE, true );
		}
	}
);

/**
 * Boot the application once WordPress has loaded all active plugins.
 *
 * The Application is a singleton; service providers are registered and
 * booted in two phases so cross-provider dependencies resolve cleanly.
 */
$renewsteady_app = RenewSteady\Core\Application::get_instance( RENEWSTEADY_PATH );

register_activation_hook( RENEWSTEADY_FILE, array( RenewSteady\Core\Plugin::class, 'activate' ) );
register_deactivation_hook( RENEWSTEADY_FILE, array( RenewSteady\Core\Plugin::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () use ( $renewsteady_app ): void {
		if ( ! RenewSteady\Support\Requirements::has_woocommerce() ) {
			add_action( 'admin_notices', array( RenewSteady\Support\Requirements::class, 'render_admin_notice' ) );
		}

		// Bootstrap even without WooCommerce so privacy export/erase keeps working.
		$renewsteady_app->bootstrap();
	}
);
