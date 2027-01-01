<?php
/**
 * Plugin Name:       Payment Comeback for WooCommerce
 * Plugin URI:        https://hookstack.pro/
 * Description:       Failed payment recovery for WooCommerce Subscriptions: turn on automatic retries and see how much money comes back.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Rishad Alam
 * Author URI:        https://profiles.wordpress.org/rishadbitcode/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       payment-comeback
 * Domain Path:       /languages
 *
 * @package PaymentComeback
 */

defined( 'ABSPATH' ) || exit;

define( 'PAYMENT_COMEBACK_VERSION', '1.0.0' );
define( 'PAYMENT_COMEBACK_FILE', __FILE__ );
define( 'PAYMENT_COMEBACK_PATH', plugin_dir_path( __FILE__ ) );
define( 'PAYMENT_COMEBACK_URL', plugin_dir_url( __FILE__ ) );

$payment_comeback_autoloader = PAYMENT_COMEBACK_PATH . 'vendor/autoload.php';

if ( ! is_readable( $payment_comeback_autoloader ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Payment Comeback is missing some of its files. Delete the plugin and install it again from the Plugins screen.', 'payment-comeback' );
			echo '</p></div>';
		}
	);

	return;
}

require_once $payment_comeback_autoloader;
require_once PAYMENT_COMEBACK_PATH . 'src/Support/helpers.php';

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PAYMENT_COMEBACK_FILE, true );
			Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PAYMENT_COMEBACK_FILE, true );
		}
	}
);

/**
 * Boot the application once WordPress has loaded all active plugins.
 *
 * The Application is a singleton; service providers are registered and
 * booted in two phases so cross-provider dependencies resolve cleanly.
 */
$payment_comeback_app = PaymentComeback\Core\Application::get_instance( PAYMENT_COMEBACK_PATH );

register_activation_hook( PAYMENT_COMEBACK_FILE, array( PaymentComeback\Core\Plugin::class, 'activate' ) );
register_deactivation_hook( PAYMENT_COMEBACK_FILE, array( PaymentComeback\Core\Plugin::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () use ( $payment_comeback_app ): void {
		if ( ! PaymentComeback\Support\Requirements::has_woocommerce() ) {
			add_action( 'admin_notices', array( PaymentComeback\Support\Requirements::class, 'render_admin_notice' ) );
		}

		// Bootstrap even without WooCommerce so privacy export/erase keeps working.
		$payment_comeback_app->bootstrap();
	}
);
