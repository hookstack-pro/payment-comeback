<?php
/**
 * Plugin settings store.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Typed getter/updater over the `payment_comeback_settings` option.
 *
 * @since 1.0.0
 * @api
 */
final class Settings {

	/**
	 * Option key holding the settings array.
	 *
	 * @var string
	 */
	public const OPTION = 'payment_comeback_settings';

	/**
	 * Days the activity log can be kept. 0 keeps everything.
	 *
	 * @var array<int, int>
	 */
	public const LOG_DAYS = array( 30, 90, 365, 0 );

	/**
	 * Default values for every setting.
	 *
	 * @since 1.0.0
	 *
	 * @return array{log_days: int}
	 */
	public function defaults(): array {
		return array(
			'log_days' => 90,
		);
	}

	/**
	 * All settings, with defaults for missing keys.
	 *
	 * @since 1.0.0
	 *
	 * @return array{log_days: int}
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );

		return $this->sanitise( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Merge and save changed settings.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $values Keys to change.
	 * @return array{log_days: int}
	 */
	public function update( array $values ): array {
		$next = $this->sanitise( array_merge( $this->all(), $values ) );

		update_option( self::OPTION, $next, false );

		return $next;
	}

	/**
	 * Keep known keys and valid values only.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $values Raw values.
	 * @return array{log_days: int}
	 */
	private function sanitise( array $values ): array {
		$defaults = $this->defaults();
		$days     = isset( $values['log_days'] ) && is_numeric( $values['log_days'] ) ? (int) $values['log_days'] : $defaults['log_days'];

		return array(
			'log_days' => in_array( $days, self::LOG_DAYS, true ) ? $days : $defaults['log_days'],
		);
	}
}
