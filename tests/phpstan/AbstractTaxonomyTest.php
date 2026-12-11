<?php
/**
 * PHPStan type tests for AbstractTaxonomy.
 *
 * @package rtCamp\WPPrimitives\Tests\PHPStan
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\PHPStan;

use rtCamp\WPPrimitives\Contracts\Abstracts\AbstractTaxonomy;
use function PHPStan\Testing\assertType;

/**
 * A taxonomy with translated labels and typed custom options.
 */
final class TaxonomyFixture extends AbstractTaxonomy {
	/**
	 * {@inheritDoc}
	 */
	public static function get_slug(): string {
		return 'genre';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function get_object_types(): array {
		return [ 'post' ];
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_singular_label(): string {
		return __( 'Genre', 'wp-primitives' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_plural_label(): string {
		return __( 'Genres', 'wp-primitives' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_custom_options(): array {
		return [
			'show_tagcloud' => false,
			'rewrite'       => [ 'slug' => 'genres' ],
		];
	}
}

$options = ( new TaxonomyFixture() )->get_options();

if ( isset( $options['show_tagcloud'], $options['rewrite'] ) ) {
	assertType( 'bool', $options['show_tagcloud'] );
	assertType( 'array{slug?: string, with_front?: bool, hierarchical?: bool, ep_mask?: int}|bool', $options['rewrite'] );
}
