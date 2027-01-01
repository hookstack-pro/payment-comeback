<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package RenewSteady
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$renewsteady_autoloader = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $renewsteady_autoloader ) ) {
	require_once $renewsteady_autoloader;

	// The main plugin file is not loaded during uninstall, so set the base path here.
	RenewSteady\Core\Application::get_instance( plugin_dir_path( __FILE__ ) );
	RenewSteady\Core\Plugin::uninstall();
} else {
	// No autoloader (e.g. truncated install): mirror Plugin::uninstall() with direct $wpdb calls.
	$renewsteady_uninstall_site = static function (): void {
		global $wpdb;

		$scheduled_hooks = array( 'renewsteady_cleanup', 'renewsteady_import' );

		foreach ( $scheduled_hooks as $scheduled_hook ) {
			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( $scheduled_hook );
			}

			wp_unschedule_hook( $scheduled_hook );
		}

		$tables = array( $wpdb->prefix . 'renewsteady_logs', $wpdb->prefix . 'renewsteady_failures' );

		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		}

		$options = array(
			'renewsteady_settings',
			'renewsteady_schedule',
			'renewsteady_history',
			'renewsteady_db_version',
			'renewsteady_migrations',
		);

		foreach ( $options as $option ) {
			delete_option( $option );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transients with per-visitor names cannot be deleted one by one.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_renewsteady_' ) . '%', $wpdb->esc_like( '_transient_timeout_renewsteady_' ) . '%' ) );
	};

	if ( is_multisite() ) {
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $renewsteady_site_id ) {
			switch_to_blog( (int) $renewsteady_site_id );
			$renewsteady_uninstall_site();
			restore_current_blog();
		}
	} else {
		$renewsteady_uninstall_site();
	}
}
