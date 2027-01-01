<?php
/**
 * `wp payment-comeback migrate` command.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Console\Commands;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Console\Command;
use PaymentComeback\Database\Migrator;
use WP_CLI;

/**
 * Runs pending database migrations.
 *
 * @since 1.0.0
 */
final class MigrateCommand extends Command {

	/**
	 * Run pending migrations.
	 *
	 * ## EXAMPLES
	 *
	 *     wp payment-comeback migrate
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		$this->app->make( Migrator::class )->run();

		WP_CLI::success( 'Migrations complete.' );
	}
}
