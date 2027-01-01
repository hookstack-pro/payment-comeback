<?php
/**
 * Create the activity log table.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Database\Migration;

return new class() extends Migration {

	/**
	 * Create the table.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function up(): void {
		$table           = $this->prefix() . 'logs';
		$charset_collate = $this->charset_collate();

		$this->run_schema(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at datetime NOT NULL,
				level varchar(20) NOT NULL DEFAULT 'info',
				event varchar(50) NOT NULL DEFAULT '',
				message text NOT NULL,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY order_id (order_id)
			) {$charset_collate};"
		);
	}

	/**
	 * Drop the table.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function down(): void {
		$this->drop_table( $this->prefix() . 'logs' );
	}
};
