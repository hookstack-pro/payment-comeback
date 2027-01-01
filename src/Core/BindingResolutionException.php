<?php
/**
 * Container binding resolution exception.
 *
 * @package RenewSteady
 */

declare( strict_types=1 );

namespace RenewSteady\Core;

defined( 'ABSPATH' ) || exit;

use Exception;

/**
 * Thrown when the container cannot resolve a requested binding.
 *
 * @since 1.0.0
 */
final class BindingResolutionException extends Exception {

}
