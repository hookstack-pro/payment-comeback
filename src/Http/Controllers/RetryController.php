<?php
/**
 * Retry screen.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\Application;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Recovery\RetrySchedule;
use PaymentComeback\Subscriptions\Subscriptions;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Reads and changes when failed renewals are tried again.
 *
 * @since 1.0.0
 */
final class RetryController extends Controller {

	/**
	 * Retry schedule.
	 *
	 * @var RetrySchedule
	 */
	private $schedule;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Activity log.
	 *
	 * @var LogRepository
	 */
	private $logs;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application   $app           Application instance.
	 * @param RetrySchedule $schedule      Retry schedule.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 * @param LogRepository $logs          Activity log.
	 */
	public function __construct( Application $app, RetrySchedule $schedule, Subscriptions $subscriptions, LogRepository $logs ) {
		parent::__construct( $app );
		$this->schedule      = $schedule;
		$this->subscriptions = $subscriptions;
		$this->logs          = $logs;
	}

	/**
	 * The current schedule and the ready-made ones.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function index(): WP_REST_Response {
		$schedule = $this->schedule->get();
		$presets  = array();

		foreach ( RetrySchedule::PRESETS as $key => $waits ) {
			$presets[] = array(
				'key'   => $key,
				'waits' => $waits,
			);
		}

		return $this->respond(
			array(
				'enabled'     => $this->subscriptions->are_retries_on(),
				'preset'      => $schedule['preset'],
				'waits'       => $schedule['waits'],
				'presets'     => $presets,
				'recommended' => RetrySchedule::RECOMMENDED,
				'without'     => $this->subscriptions->methods_without_retry(),
				'limits'      => array(
					'tries'     => RetrySchedule::MAX_TRIES,
					'min_hours' => RetrySchedule::MIN_HOURS,
					'max_hours' => RetrySchedule::MAX_HOURS,
					'in_all'    => RetrySchedule::MAX_IN_ALL,
				),
			)
		);
	}

	/**
	 * Turn retries on or off, or save a schedule.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		if ( ! $this->subscriptions->is_ready() ) {
			return new WP_Error( 'payment_comeback_no_subscriptions', __( 'Turn on WooCommerce Subscriptions first.', 'payment-comeback' ), array( 'status' => 409 ) );
		}

		$enabled = $request->get_param( 'enabled' );
		$on      = is_scalar( $enabled ) && rest_sanitize_boolean( (string) $enabled );
		$preset  = $request->get_param( 'preset' );
		$waits   = $request->get_param( 'waits' );

		if ( null === $preset && $on && ! $this->schedule->get()['chosen'] ) {
			$preset = RetrySchedule::RECOMMENDED;
		}

		if ( is_string( $preset ) ) {
			$problem = $this->schedule->save( sanitize_key( $preset ), is_array( $waits ) ? $waits : array() );

			if ( '' !== $problem ) {
				return new WP_Error( 'payment_comeback_schedule', $problem, array( 'status' => 400 ) );
			}

			$this->logs->log( 'info', 'schedule', __( 'Retry schedule changed.', 'payment-comeback' ) );
		}

		if ( null !== $enabled && $on !== $this->subscriptions->are_retries_on() ) {
			$this->subscriptions->turn_retries( $on );
			$this->logs->log( 'info', 'retries', $on ? __( 'Retries turned on.', 'payment-comeback' ) : __( 'Retries turned off.', 'payment-comeback' ) );
		}

		return $this->index();
	}
}
