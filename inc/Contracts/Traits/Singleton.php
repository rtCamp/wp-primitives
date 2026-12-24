<?php
/**
 * Singleton trait.
 *
 * Prefer dependency injection. Don't use this in a class with several subclasses:
 * they share one static instance.
 *
 * @package rtCamp\WPPrimitives\Contracts\Traits
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Traits;

/**
 * Singleton trait.
 */
trait Singleton {
	/**
	 * The single instance of the class using this trait.
	 *
	 * @var ?static
	 */
	protected static $instance;

	/**
	 * Protected to prevent direct instantiation.
	 *
	 * When overriding, assign `static::$instance = $this;` first so get_instance() returns this object during construction.
	 */
	protected function __construct() {
		// To be implemented by the class using the trait.
	}

	/**
	 * Get the instance of the class.
	 */
	public static function get_instance(): static {
		if ( ! isset( static::$instance ) ) {
			static::$instance = new static();
		}

		return static::$instance;
	}

	/**
	 * Prevent the class from being cloned.
	 */
	final public function __clone() {
		_doing_it_wrong(
			__FUNCTION__,
			sprintf(
				// translators: %s: Class name.
				esc_html__( 'The %s class should not be cloned.', 'wp-primitives' ),
				esc_html( static::class ),
			),
			'1.0.0'
		);
	}

	/**
	 * Prevent the class from being deserialized.
	 */
	final public function __wakeup() {
		_doing_it_wrong(
			__FUNCTION__,
			sprintf(
				// translators: %s: Class name.
				esc_html__( 'De-serializing instances of %s is not allowed.', 'wp-primitives' ),
				esc_html( static::class ),
			),
			'1.0.0'
		);
	}
}
