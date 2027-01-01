<?php
/**
 * Route facade.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support\Facades;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Http\Router;

/**
 * Static proxy to the {@see Router} singleton.
 *
 * @since 1.0.0
 *
 * @method static \PaymentComeback\Http\Route get( string $endpoint, \Closure|array{0: class-string, 1: string} $handler )
 * @method static \PaymentComeback\Http\Route post( string $endpoint, \Closure|array{0: class-string, 1: string} $handler )
 * @method static \PaymentComeback\Http\Route put( string $endpoint, \Closure|array{0: class-string, 1: string} $handler )
 * @method static \PaymentComeback\Http\Route patch( string $endpoint, \Closure|array{0: class-string, 1: string} $handler )
 * @method static \PaymentComeback\Http\Route delete( string $endpoint, \Closure|array{0: class-string, 1: string} $handler )
 * @method static string get_namespace()
 */
final class Route extends Facade {

	/**
	 * Get the container identifier the facade proxies to.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	protected static function get_facade_accessor(): string {
		return Router::class;
	}
}
