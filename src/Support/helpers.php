<?php
/**
 * Global helper functions.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\Application;

if ( ! function_exists( 'payment_comeback' ) ) {
	/**
	 * Resolve a service from the container, or return the application itself.
	 *
	 * @since 1.0.0
	 *
	 * @template THelper of object
	 *
	 * @param class-string<THelper>|string|null $id         Identifier to resolve, or null for the app.
	 * @param array<string, mixed>              $parameters Named overrides for constructor parameters.
	 * @return ( $id is class-string<THelper> ? THelper : ( $id is null ? Application : mixed ) )
	 */
	function payment_comeback( ?string $id = null, array $parameters = array() ) {
		$app = Application::get_instance();

		if ( null === $id ) {
			return $app;
		}

		return $app->make( $id, $parameters );
	}
}
