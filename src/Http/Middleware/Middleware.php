<?php
/**
 * Middleware contract.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Http\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;

/**
 * Contract for REST middleware run inside the permission callback.
 *
 * @since 1.0.0
 */
interface Middleware {

	/**
	 * Handle the request.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current REST request.
	 * @return true|WP_Error
	 */
	public function handle( WP_REST_Request $request );
}
