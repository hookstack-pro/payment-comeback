<?php
/**
 * Plugin lifecycle hooks (activation, deactivation, uninstall).
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Core;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Cron\Cleanup;
use PaymentComeback\Cron\Scheduler;
use PaymentComeback\Database\Migrator;
use PaymentComeback\Recovery\History;
use PaymentComeback\Support\Requirements;

/**
 * Centralises activation, deactivation and uninstall behaviour.
 *
 * @since 1.0.0
 */
final class Plugin {

	/**
	 * The plugin's tables, without the WordPress prefix.
	 *
	 * @var array<int, string>
	 */
	private const TABLES = array( 'payment_comeback_logs', 'payment_comeback_failures' );

	/**
	 * The plugin's options.
	 *
	 * @var array<int, string>
	 */
	private const OPTIONS = array(
		'payment_comeback_settings',
		'payment_comeback_schedule',
		'payment_comeback_history',
		'payment_comeback_db_version',
		'payment_comeback_migrations',
	);

	/**
	 * Run on plugin activation.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $network_wide Whether WordPress is activating the plugin for every site of a network.
	 * @return void
	 */
	public static function activate( $network_wide = false ): void {
		if ( ! Requirements::has_woocommerce() ) {
			wp_die(
				esc_html__( 'Payment Comeback requires WooCommerce to be installed and active.', 'payment-comeback' ),
				esc_html__( 'Plugin dependency missing', 'payment-comeback' ),
				array( 'back_link' => true )
			);
		}

		if ( ! $network_wide || ! is_multisite() ) {
			self::activate_site();

			return;
		}

		// Each site's schedules are set up on its own next request, so one activation request stays short.
		self::for_each_site( true, array( self::class, 'migrate_site' ) );
	}

	/**
	 * Create the current site's tables.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function migrate_site(): void {
		Application::get_instance()->make( Migrator::class )->run();
	}

	/**
	 * Create the current site's tables and schedules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function activate_site(): void {
		$app = Application::get_instance();

		$app->make( Migrator::class )->run();

		/**
		 * Fires after Payment Comeback has finished its activation routine.
		 *
		 * @since 1.0.0
		 *
		 * @param Application $app The application instance.
		 */
		do_action( 'payment_comeback_activated', $app );
	}

	/**
	 * Run on plugin deactivation.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $network_wide Whether WordPress is deactivating the plugin for every site of a network.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ): void {
		self::for_each_site( (bool) $network_wide, array( self::class, 'deactivate_site' ) );
	}

	/**
	 * Stop the current site's scheduled jobs.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function deactivate_site(): void {
		$app = Application::get_instance();

		self::clear_scheduled_actions( $app );

		/**
		 * Fires after Payment Comeback has finished its deactivation routine.
		 *
		 * @since 1.0.0
		 *
		 * @param Application $app The application instance.
		 */
		do_action( 'payment_comeback_deactivated', $app );
	}

	/**
	 * Set up a site added to a network where Payment Comeback is network-active.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Site $site The new site.
	 * @return void
	 */
	public static function initialize_site( $site ): void {
		if ( ! $site instanceof \WP_Site || ! defined( 'PAYMENT_COMEBACK_FILE' ) ) {
			return;
		}

		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );

		if ( ! isset( $network_plugins[ plugin_basename( PAYMENT_COMEBACK_FILE ) ] ) ) {
			return;
		}

		switch_to_blog( (int) $site->blog_id );

		try {
			self::migrate_site();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * Run a per-site routine on this site, or on every site of the network.
	 *
	 * @since 1.0.0
	 *
	 * @param bool     $network_wide Whether the plugin is being (de)activated for the whole network.
	 * @param callable $routine      Per-site routine.
	 * @return void
	 */
	private static function for_each_site( bool $network_wide, callable $routine ): void {
		if ( ! $network_wide || ! is_multisite() ) {
			$routine();

			return;
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );

			try {
				$routine();
			} finally {
				restore_current_blog();
			}
		}
	}

	/**
	 * Run on plugin uninstall.
	 *
	 * On multisite every site keeps its own tables, options and jobs, so each one is cleaned.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		$app = Application::get_instance();

		if ( ! is_multisite() ) {
			self::uninstall_site( $app );

			return;
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );

			try {
				self::uninstall_site( $app );
			} finally {
				restore_current_blog();
			}
		}
	}

	/**
	 * Remove the current site's jobs, tables and options.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app Application container.
	 * @return void
	 */
	private static function uninstall_site( Application $app ): void {
		self::clear_scheduled_actions( $app );

		$app->make( Migrator::class )->rollback();

		global $wpdb;

		foreach ( self::TABLES as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall removes the plugin's own tables, even when the migration record is gone.
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $table ) );
		}

		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transients with per-visitor names cannot be deleted one by one.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_payment_comeback_' ) . '%', $wpdb->esc_like( '_transient_timeout_payment_comeback_' ) . '%' ) );

		/**
		 * Fires after Payment Comeback has finished its uninstall routine.
		 *
		 * On multisite it fires once per site, while that site is switched to.
		 *
		 * @since 1.0.0
		 *
		 * @param Application $app The application instance.
		 */
		do_action( 'payment_comeback_uninstalled', $app );
	}

	/**
	 * Remove every recurring and one-off job owned by the plugin.
	 *
	 * Called directly because service providers may not have booted during lifecycle requests.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app Application container.
	 * @return void
	 */
	private static function clear_scheduled_actions( Application $app ): void {
		$scheduler = $app->make( Scheduler::class );

		$scheduler->clear( Cleanup::HOOK );
		$scheduler->clear( History::HOOK );
	}
}
