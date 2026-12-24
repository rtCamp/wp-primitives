<?php
/**
 * Interface for Registrable classes.
 *
 * A Registrable class adds WordPress actions and filters in register_hooks().
 *
 * @package rtCamp\WPPrimitives\Contracts\Interfaces
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Interfaces;

/**
 * Interface - Registrable
 */
interface Registrable {
	/**
	 * Registers class methods to WordPress.
	 */
	public function register_hooks(): void;
}
