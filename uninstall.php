<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package PaymentComeback
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$payment_comeback_autoloader = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $payment_comeback_autoloader ) ) {
	require_once $payment_comeback_autoloader;

	// The main plugin file is not loaded during uninstall, so set the base path here.
	PaymentComeback\Core\Application::get_instance( plugin_dir_path( __FILE__ ) );
	PaymentComeback\Core\Plugin::uninstall();
} else {
	// No autoloader (e.g. truncated install): mirror Plugin::uninstall() with direct $wpdb calls.
	$payment_comeback_uninstall_site = static function (): void {
		global $wpdb;

		$scheduled_hooks = array( 'payment_comeback_cleanup', 'payment_comeback_import' );

		foreach ( $scheduled_hooks as $scheduled_hook ) {
			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( $scheduled_hook );
			}

			wp_unschedule_hook( $scheduled_hook );
		}

		$tables = array( $wpdb->prefix . 'payment_comeback_logs', $wpdb->prefix . 'payment_comeback_failures' );

		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		}

		$options = array(
			'payment_comeback_settings',
			'payment_comeback_schedule',
			'payment_comeback_history',
			'payment_comeback_db_version',
			'payment_comeback_migrations',
		);

		foreach ( $options as $option ) {
			delete_option( $option );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transients with per-visitor names cannot be deleted one by one.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_payment_comeback_' ) . '%', $wpdb->esc_like( '_transient_timeout_payment_comeback_' ) . '%' ) );
	};

	if ( is_multisite() ) {
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $payment_comeback_site_id ) {
			switch_to_blog( (int) $payment_comeback_site_id );
			$payment_comeback_uninstall_site();
			restore_current_blog();
		}
	} else {
		$payment_comeback_uninstall_site();
	}
}
