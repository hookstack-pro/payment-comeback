<?php
/**
 * Settings controller.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Http\Controllers;

defined( 'ABSPATH' ) || exit;

use RenewSteady\Core\Application;
use RenewSteady\Support\Settings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Reads and updates plugin settings.
 *
 * @since 1.0.0
 */
final class SettingsController extends Controller {

	/**
	 * Settings store.
	 *
	 * @since 1.0.0
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app      Application instance.
	 * @param Settings    $settings Settings store.
	 */
	public function __construct( Application $app, Settings $settings ) {
		parent::__construct( $app );
		$this->settings = $settings;
	}

	/**
	 * Return the current settings.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function index(): WP_REST_Response {
		return $this->respond( $this->settings->all() );
	}

	/**
	 * Save settings; a missing key keeps its value.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response
	 */
	public function update( WP_REST_Request $request ): WP_REST_Response {
		$input = array();

		foreach ( array_keys( $this->settings->defaults() ) as $key ) {
			$value = $request->get_param( $key );

			if ( null !== $value ) {
				$input[ $key ] = $value;
			}
		}

		return $this->respond( $this->settings->update( $input ) );
	}
}
