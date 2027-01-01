<?php
/**
 * Failed renewal model.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Models;

defined( 'ABSPATH' ) || exit;

/**
 * One row for each renewal order whose payment failed at least once.
 *
 * @since 1.0.0
 */
final class Failure extends Model {

	/**
	 * Table name without the plugin prefix.
	 *
	 * @var string
	 */
	protected $table = 'failures';

	/**
	 * Columns that can be written.
	 *
	 * @var array<int, string>
	 */
	protected $fillable = array(
		'order_id',
		'subscription_id',
		'customer_id',
		'amount',
		'refunded',
		'currency',
		'gateway',
		'reason',
		'attempts',
		'status',
		'source',
		'from_history',
		'failed_at',
		'resolved_at',
		'customer_tried_at',
		'saved_card',
	);
}
