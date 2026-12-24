<?php
/**
 * Interface for Shareable classes.
 *
 * {@see rtCamp\WPPrimitives\Contracts\Traits\Loader} caches these for retrieval with ::get_shared().
 *
 * Like Singleton, this adds hidden shared state. Use it only when code needs the same instance after loading.
 *
 * @package rtCamp\WPPrimitives\Contracts\Interfaces
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Interfaces;

/**
 * Interface - Shareable
 */
interface Shareable {
	// noop.
}
