<?php
/**
 * Nonce verification middleware.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Http\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;

/**
 * Verifies the `X-WP-Nonce` request header against the `wp_rest` action.
 *
 * @since 1.0.0
 */
final class VerifyNonce implements Middleware {

	/**
	 * Handle the request.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The current REST request.
	 * @return true|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );

		if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'wp_rest' ) ) {
			return new WP_Error(
				'payment_comeback_invalid_nonce',
				__( 'Your session has expired. Please reload the page and try again.', 'payment-comeback' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}
}
