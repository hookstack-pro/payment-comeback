<?php
/**
 * LogEntry model.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Models;

defined( 'ABSPATH' ) || exit;

/**
 * One row in `{$wpdb->prefix}payment_comeback_logs` — a single activity-log event.
 *
 * @since 1.0.0
 */
final class LogEntry extends Model {

	/**
	 * Informational event.
	 *
	 * @var string
	 */
	public const LEVEL_INFO = 'info';

	/**
	 * A positive outcome (e.g. money won back).
	 *
	 * @var string
	 */
	public const LEVEL_SUCCESS = 'success';

	/**
	 * Something noteworthy that is not an error.
	 *
	 * @var string
	 */
	public const LEVEL_WARNING = 'warning';

	/**
	 * A failure (e.g. a payment that could not be read).
	 *
	 * @var string
	 */
	public const LEVEL_ERROR = 'error';

	/**
	 * The full level vocabulary.
	 *
	 * @var array<int, string>
	 */
	public const LEVELS = array(
		self::LEVEL_INFO,
		self::LEVEL_SUCCESS,
		self::LEVEL_WARNING,
		self::LEVEL_ERROR,
	);

	/**
	 * Unprefixed table suffix; resolves to `{$wpdb->prefix}payment_comeback_logs`.
	 *
	 * @var string
	 */
	protected $table = 'logs';

	/**
	 * Primary key column.
	 *
	 * @var string
	 */
	protected $primary_key = 'id';

	/**
	 * Mass-assignable columns.
	 *
	 * @var array<int, string>
	 */
	protected $fillable = array(
		'created_at',
		'level',
		'event',
		'message',
		'order_id',
	);

	/**
	 * Column cast hints.
	 *
	 * @var array<string, string>
	 */
	protected $casts = array(
		'id'       => 'integer',
		'order_id' => 'integer',
	);
}
