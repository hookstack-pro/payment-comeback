<?php
/**
 * String helpers.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Small string helpers.
 *
 * @since 1.0.0
 */
final class Str {

	/**
	 * Convert a value to StudlyCase.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value The input string.
	 * @return string
	 */
	public static function studly( string $value ): string {
		$words = str_replace( array( '-', '_' ), ' ', $value );
		$words = ucwords( $words );

		return str_replace( ' ', '', $words );
	}

	/**
	 * Convert a value to camelCase.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value The input string.
	 * @return string
	 */
	public static function camel( string $value ): string {
		return lcfirst( self::studly( $value ) );
	}

	/**
	 * Convert a value to snake_case.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value The input string.
	 * @return string
	 */
	public static function snake( string $value ): string {
		$value = (string) preg_replace( '/\s+/u', '', ucwords( $value ) );
		$value = (string) preg_replace( '/(.)(?=[A-Z])/u', '$1_', $value );

		return strtolower( $value );
	}

	/**
	 * Convert a value to kebab-case.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value The input string.
	 * @return string
	 */
	public static function kebab( string $value ): string {
		return str_replace( '_', '-', self::snake( $value ) );
	}

	/**
	 * Remove anything that looks like a link or a merge tag from a name, which emails print as text.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Sanitised name.
	 * @return string
	 */
	public static function without_links( string $value ): string {
		$value = str_replace( array( '{', '}' ), ' ', $value );
		// Zero-width characters can hide inside a domain (joiners only next to Latin letters, where no script needs them),
		// and these dots read like "." to people and some mail apps.
		$value = (string) preg_replace( '~[\x{200B}\x{2060}\x{FEFF}\x{00AD}]|(?<=[A-Za-z0-9.])[\x{200C}\x{200D}]|[\x{200C}\x{200D}](?=[A-Za-z0-9.])~u', '', $value );
		$value = (string) preg_replace( '~[\x{3002}\x{FF0E}\x{FF61}\x{2024}\x{FE52}]~u', '.', $value );
		$value = (string) preg_replace(
			array(
				'~[a-z][a-z0-9+.\-]*://\S*~i',
				'~\bwww\.\S*~i',
				'~\b(?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+[a-z]{2,}[/:?#]\S*~i',
				'~\b(?i:(?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+)[a-z]{2,}\b~',
				'~\b(?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+(?:com|net|org|info|biz|io|co|xyz|top|site|online|shop|store|app|club|link|click|live|ru|cn)(?:\.[a-z]{2})?\b~i',
			),
			' ',
			$value
		);

		// "St.Clair" and "Evil.Dev" look alike, so keep both but split them where a mail app would link them.
		$value = (string) preg_replace( '~\.(?=[\p{L}\p{M}]{2})~u', '. ', $value );

		return trim( (string) preg_replace( '~\s+~', ' ', $value ) );
	}
}
