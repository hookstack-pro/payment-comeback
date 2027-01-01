<?php
/**
 * Capability check middleware.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Http\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;

/**
 * Ensures the current user has a required capability.
 *
 * @since 1.0.0
 */
final class RequireCapability implements Middleware {

	/**
	 * Required capability.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $capability;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param string $capability Capability the current user must have.
	 */
	public function __construct( string $capability ) {
		$this->capability = $capability;
	}

	/**
	 * Handle the request.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current REST request.
	 * @return true|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( ! current_user_can( $this->capability ) ) {
			return new WP_Error(
				'payment_comeback_forbidden',
				__( 'You do not have permission to perform this action.', 'payment-comeback' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}
