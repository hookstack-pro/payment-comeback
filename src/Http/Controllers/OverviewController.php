<?php
/**
 * First screen.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\Application;
use PaymentComeback\Recovery\History;
use PaymentComeback\Recovery\Report;
use PaymentComeback\Subscriptions\Subscriptions;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The money report and the list of failed renewals.
 *
 * @since 1.0.0
 */
final class OverviewController extends Controller {

	private const LATEST = 5;

	/**
	 * Failed renewals for the screens.
	 *
	 * @var Report
	 */
	private $report;

	/**
	 * Import of old renewals.
	 *
	 * @var History
	 */
	private $history;

	/**
	 * WooCommerce Subscriptions.
	 *
	 * @var Subscriptions
	 */
	private $subscriptions;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application   $app           Application instance.
	 * @param Report        $report        Failed renewals for the screens.
	 * @param History       $history       Import of old renewals.
	 * @param Subscriptions $subscriptions WooCommerce Subscriptions.
	 */
	public function __construct( Application $app, Report $report, History $history, Subscriptions $subscriptions ) {
		parent::__construct( $app );
		$this->report        = $report;
		$this->history       = $history;
		$this->subscriptions = $subscriptions;
	}

	/**
	 * Everything the first screen shows.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function index(): WP_REST_Response {
		$state = $this->history->state();

		return $this->respond(
			array(
				'days'           => History::DAYS,
				'retries_on'     => $this->subscriptions->are_retries_on(),
				'is_copy'        => $this->subscriptions->is_copy(),
				'totals'         => $this->report->totals( History::DAYS ),
				'latest'         => $this->report->page( '', 1, self::LATEST )['items'],
				'is_reading'     => ! $state['done'],
				// Old wins leave no proof when no retry was planned, so the report says from when on it is complete.
				'complete_since' => $state['since'] > time() - History::DAYS * DAY_IN_SECONDS ? gmdate( 'Y-m-d H:i:s', $state['since'] ) : '',
			)
		);
	}

	/**
	 * One page of failed renewals.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public function failures( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond(
			$this->report->page(
				sanitize_key( (string) $request->get_param( 'status' ) ),
				(int) $request->get_param( 'page' ),
				(int) $request->get_param( 'per_page' )
			)
		);
	}
}
