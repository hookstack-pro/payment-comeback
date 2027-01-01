<?php
/**
 * Container contract.
 *
 * @package PaymentComeback
 */

declare( strict_types=1 );

namespace PaymentComeback\Core\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal PSR-11 style container contract.
 *
 * @since 1.0.0
 */
interface ContainerInterface {

	/**
	 * Resolve an entry from the container by its identifier.
	 *
	 * @since 1.0.0
	 *
	 * @param string $id Identifier (usually a fully-qualified class name).
	 * @return mixed
	 */
	public function get( string $id );

	/**
	 * Determine whether the container can resolve the given identifier.
	 *
	 * @since 1.0.0
	 *
	 * @param string $id Identifier (usually a fully-qualified class name).
	 * @return bool
	 */
	public function has( string $id ): bool;
}
