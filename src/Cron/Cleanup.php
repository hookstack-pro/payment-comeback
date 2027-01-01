<?php
/**
 * Daily cleanup job.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Cron;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Data\Failures;
use PaymentComeback\Data\LogRepository;
use PaymentComeback\Recovery\Cases;
use PaymentComeback\Support\Settings;

/**
 * Deletes old data, and checks open failed renewals in case an event was missed.
 *
 * @since 1.0.0
 */
final class Cleanup {

	/**
	 * Job hook.
	 *
	 * @var string
	 */
	public const HOOK = 'payment_comeback_cleanup';

	/**
	 * Activity log.
	 *
	 * @var LogRepository
	 */
	private $logs;

	/**
	 * Settings store.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Failed renewals.
	 *
	 * @var Failures
	 */
	private $failures;

	/**
	 * Life of the failed renewals.
	 *
	 * @var Cases
	 */
	private $cases;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param LogRepository $logs     Activity log.
	 * @param Settings      $settings Settings store.
	 * @param Failures      $failures Failed renewals.
	 * @param Cases         $cases    Life of the failed renewals.
	 */
	public function __construct( LogRepository $logs, Settings $settings, Failures $failures, Cases $cases ) {
		$this->logs     = $logs;
		$this->settings = $settings;
		$this->failures = $failures;
		$this->cases    = $cases;
	}

	/**
	 * Run the cleanup.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run(): void {
		$days = $this->settings->all()['log_days'];

		if ( $days > 0 ) {
			$this->logs->delete_older_than( $days );
		}

		$this->failures->delete_closed_before( gmdate( 'Y-m-d H:i:s', time() - 2 * YEAR_IN_SECONDS ) );
		$this->cases->check_open();
	}
}
