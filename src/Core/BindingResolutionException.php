<?php
/**
 * Container binding resolution exception.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Core;

defined( 'ABSPATH' ) || exit;

use Exception;

/**
 * Thrown when the container cannot resolve a requested binding.
 *
 * @since 1.0.0
 */
final class BindingResolutionException extends Exception {

}
