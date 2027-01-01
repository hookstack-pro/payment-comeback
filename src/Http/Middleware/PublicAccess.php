<?php
/**
 * Public-access middleware.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Http\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;

/**
 * Explicit opt-in for an unauthenticated route.
 *
 * The kernel denies routes with an empty middleware stack; a public endpoint declares this via
 * {@see \RenewSteady\Http\Route::public()}.
 *
 * @since 1.0.0
 */
final class PublicAccess implements Middleware {

	/**
	 * Handle the request.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current REST request.
	 * @return true
	 */
	public function handle( WP_REST_Request $request ) {
		return true;
	}
}
