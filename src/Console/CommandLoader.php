<?php
/**
 * WP-CLI command loader.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Console;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Console\Commands\MigrateCommand;
use PaymentComeback\Core\Application;
use WP_CLI;

/**
 * Registers the plugin's WP-CLI commands.
 *
 * @since 1.0.0
 */
final class CommandLoader {

	/**
	 * The application instance.
	 *
	 * @since 1.0.0
	 * @var Application
	 */
	private $app;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app The application instance.
	 */
	public function __construct( Application $app ) {
		$this->app = $app;
	}

	/**
	 * Register the commands with WP-CLI.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		WP_CLI::add_command( 'payment-comeback migrate', $this->app->make( MigrateCommand::class ) );
	}
}
