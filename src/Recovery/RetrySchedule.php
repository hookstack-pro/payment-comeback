<?php
/**
 * When a failed renewal is tried again.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Recovery;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Support\ExtensionPoints;
use WC_Order;

/**
 * Hands the owner's schedule to WooCommerce Subscriptions.
 *
 * @since 1.0.0
 * @api
 */
final class RetrySchedule {

	/**
	 * Option with the chosen schedule. Without it, WooCommerce Subscriptions keeps its own rules.
	 *
	 * @var string
	 */
	public const OPTION = 'payment_comeback_schedule';

	public const OWN = 'own';

	/** The schedule the button on the first screen turns on. */
	public const RECOMMENDED = 'steady';

	/** Same waits as WooCommerce Subscriptions. */
	public const DEFAULT = 'quick';

	/** Hours between the tries. */
	public const PRESETS = array(
		'quick'  => array( 12, 12, 24, 48, 72 ),
		'steady' => array( 24, 48, 48, 72, 72, 72 ),
		'long'   => array( 24, 48, 72, 72, 96, 120, 120, 120 ),
	);

	public const MAX_TRIES  = 8;
	public const MIN_HOURS  = 6;
	public const MAX_HOURS  = 240;
	public const MAX_IN_ALL = 672;

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * Decline codes of this request.
	 *
	 * @var DeclineCodes
	 */
	private $codes;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Failures     $failures Failed renewals.
	 * @param DeclineCodes $codes    Decline codes of this request.
	 */
	public function __construct( Failures $failures, DeclineCodes $codes ) {
		$this->failures = $failures;
		$this->codes    = $codes;
	}

	/**
	 * Add the filter.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wcs_get_retry_rule_raw', array( $this, 'rule' ), 20, 3 );
	}

	/**
	 * The chosen schedule.
	 *
	 * @since 1.0.0
	 *
	 * @return array{preset: string, waits: array<int, int>, chosen: bool}
	 */
	public function get(): array {
		$stored = get_option( self::OPTION, array() );
		$preset = is_array( $stored ) && isset( $stored['preset'] ) && is_string( $stored['preset'] ) ? $stored['preset'] : '';
		$waits  = is_array( $stored ) && isset( $stored['waits'] ) && is_array( $stored['waits'] ) ? array_values( array_map( 'intval', $stored['waits'] ) ) : array();

		if ( self::OWN === $preset && '' === $this->problem( $waits ) ) {
			return array(
				'preset' => $preset,
				'waits'  => $waits,
				'chosen' => true,
			);
		}

		return array(
			'preset' => isset( self::PRESETS[ $preset ] ) ? $preset : self::DEFAULT,
			'waits'  => self::PRESETS[ $preset ] ?? self::PRESETS[ self::DEFAULT ],
			'chosen' => isset( self::PRESETS[ $preset ] ),
		);
	}

	/**
	 * Save a schedule.
	 *
	 * @since 1.0.0
	 *
	 * @param string            $preset One of PRESETS, or OWN.
	 * @param array<int, mixed> $waits  Hours between the tries, for OWN.
	 * @return string What is wrong with it, or empty when it was saved.
	 */
	public function save( string $preset, array $waits ): string {
		if ( self::OWN !== $preset && ! isset( self::PRESETS[ $preset ] ) ) {
			return __( 'Please choose a schedule.', 'payment-comeback' );
		}

		$waits   = self::OWN === $preset ? array_values( array_map( static fn ( $hours ): int => is_numeric( $hours ) ? (int) $hours : 0, $waits ) ) : array();
		$problem = self::OWN === $preset ? $this->problem( $waits ) : '';

		if ( '' === $problem ) {
			update_option(
				self::OPTION,
				array(
					'preset' => $preset,
					'waits'  => $waits,
				),
				false
			);
		}

		return $problem;
	}

	/**
	 * One rule of WooCommerce Subscriptions.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $rule     Its own rule.
	 * @param mixed $number   Number of the try, from 0.
	 * @param mixed $order_id Renewal order.
	 * @return array<string, mixed> Empty for no more tries.
	 */
	public function rule( $rule, $number, $order_id ): array {
		$number   = is_numeric( $number ) ? (int) $number : 0;
		$order_id = is_numeric( $order_id ) ? (int) $order_id : 0;
		$rule     = is_array( $rule ) ? $rule : array();
		$schedule = $this->get();

		if ( $schedule['chosen'] ) {
			$rule = $this->build( $schedule['waits'], $number );
		}

		if ( array() !== $rule && DeclineReason::is_final( $this->reason( $order_id ) ) ) {
			return array();
		}

		return ExtensionPoints::retry_rule( $rule, $number, $order_id );
	}

	/**
	 * Why the payment failed. WooCommerce Subscriptions asks for a rule once before the failure is saved, to decide which email the customer gets.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Renewal order.
	 * @return string
	 */
	private function reason( int $order_id ): string {
		$order = wc_get_order( $order_id );
		$code  = $order instanceof WC_Order ? $this->codes->peek( $order ) : '';
		$case  = '' === $code ? $this->failures->find( $order_id ) : null;

		return null === $case ? $code : $case['reason'];
	}

	/**
	 * Make a rule. The customer gets the email of WooCommerce Subscriptions at every second try and at the last one.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, int> $waits  Hours between the tries.
	 * @param int             $number Number of the try, from 0.
	 * @return array<string, mixed>
	 */
	private function build( array $waits, int $number ): array {
		if ( ! isset( $waits[ $number ] ) ) {
			return array();
		}

		$tells_customer = 1 === $number % 2 || count( $waits ) - 1 === $number;

		return array(
			'retry_after_interval'            => $waits[ $number ] * HOUR_IN_SECONDS,
			'email_template_customer'         => $tells_customer ? 'WCS_Email_Customer_Payment_Retry' : '',
			'email_template_admin'            => 'WCS_Email_Payment_Retry',
			'status_to_apply_to_order'        => 'pending',
			'status_to_apply_to_subscription' => 'on-hold',
		);
	}

	/**
	 * What is wrong with a schedule the owner made. The limits follow the rules of the card networks.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, int> $waits Hours between the tries.
	 * @return string
	 */
	private function problem( array $waits ): string {
		if ( array() === $waits || count( $waits ) > self::MAX_TRIES ) {
			/* translators: %d: highest number of tries. */
			return sprintf( __( 'Use 1 to %d tries.', 'payment-comeback' ), self::MAX_TRIES );
		}

		if ( min( $waits ) < self::MIN_HOURS || max( $waits ) > self::MAX_HOURS ) {
			/* translators: 1: shortest wait in hours, 2: longest wait in days. */
			return sprintf( __( 'Wait %1$d hours to %2$d days between two tries.', 'payment-comeback' ), self::MIN_HOURS, self::MAX_HOURS / 24 );
		}

		if ( array_sum( $waits ) > self::MAX_IN_ALL ) {
			/* translators: %d: number of days. */
			return sprintf( __( 'All tries together must fit in %d days.', 'payment-comeback' ), self::MAX_IN_ALL / 24 );
		}

		return '';
	}
}
