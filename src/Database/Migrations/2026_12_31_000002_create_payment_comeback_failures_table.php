<?php
/**
 * Create the table of failed renewals.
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
		$table           = $this->prefix() . 'failures';
		$charset_collate = $this->charset_collate();

		$this->run_schema(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL,
				subscription_id bigint(20) unsigned NOT NULL DEFAULT 0,
				customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
				amount decimal(26,8) NOT NULL DEFAULT 0,
				refunded decimal(26,8) NOT NULL DEFAULT 0,
				currency varchar(10) NOT NULL DEFAULT '',
				gateway varchar(100) NOT NULL DEFAULT '',
				reason varchar(64) NOT NULL DEFAULT '',
				attempts smallint(5) unsigned NOT NULL DEFAULT 1,
				status varchar(20) NOT NULL DEFAULT 'open',
				source varchar(20) NOT NULL DEFAULT '',
				from_history tinyint(1) unsigned NOT NULL DEFAULT 0,
				failed_at datetime NOT NULL,
				resolved_at datetime DEFAULT NULL,
				customer_tried_at datetime DEFAULT NULL,
				saved_card varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY order_id (order_id),
				KEY status_failed_at (status,failed_at),
				KEY failed_at (failed_at),
				KEY subscription_id (subscription_id),
				KEY customer_id (customer_id)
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
		$this->drop_table( $this->prefix() . 'failures' );
	}
};
