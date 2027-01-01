<?php
/**
 * Base WP-CLI command.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Console;

defined( 'ABSPATH' ) || exit;

use PaymentComeback\Core\Application;

/**
 * Base class for WP-CLI commands, with container access and safe file writing.
 *
 * @since 1.0.0
 */
abstract class Command {

	/**
	 * The application instance.
	 *
	 * @since 1.0.0
	 * @var Application
	 */
	protected $app;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Application $app The application instance.
	 */
	public function __construct( Application $app ) {
		$this->app = $app;
	}

	/**
	 * Validate that a string is a safe PHP class name.
	 *
	 * Blocks path-traversal sequences from reaching the generated file path.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class_name The candidate class name.
	 * @return bool
	 */
	protected function is_valid_class_name( string $class_name ): bool {
		return 1 === preg_match( '/^[A-Za-z][A-Za-z0-9]*$/', $class_name );
	}
}
