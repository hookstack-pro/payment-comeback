<?php
/**
 * Runtime dependency checks.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the WooCommerce dependency safe on WordPress versions that do not
 * enforce the Requires Plugins header.
 *
 * @since 1.0.0
 */
final class Requirements {

	/**
	 * Determine whether WooCommerce has loaded.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function has_woocommerce(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Render the dependency notice for administrators.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function render_admin_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'RenewSteady requires WooCommerce to be installed and active.', 'renewsteady' );
		echo '</p></div>';
	}
}
