<?php
/**
 * PHPStan type tests for AbstractPostType.
 *
 * @package rtCamp\WPPrimitives\Tests\PHPStan
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\PHPStan;

use rtCamp\WPPrimitives\Contracts\Abstracts\AbstractPostType;
use function PHPStan\Testing\assertType;

/**
 * A post type with translated labels and typed custom options.
 */
final class PostTypeFixture extends AbstractPostType {
	/**
	 * {@inheritDoc}
	 */
	public static function get_slug(): string {
		return 'book';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_singular_label(): string {
		return __( 'Book', 'wp-primitives' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_plural_label(): string {
		return __( 'Books', 'wp-primitives' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_menu_icon(): string {
		return 'dashicons-book';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_labels(): array {
		return array_merge(
			parent::get_labels(),
			[ 'add_new_item' => __( 'Add New Book', 'wp-primitives' ) ]
		);
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_custom_options(): array {
		return [
			'has_archive' => 'books',
			'rewrite'     => [ 'slug' => 'books' ],
		];
	}
}

$options = ( new PostTypeFixture() )->get_options();

if ( isset( $options['menu_position'], $options['rewrite'], $options['has_archive'] ) ) {
	assertType( 'int', $options['menu_position'] );
	assertType( 'array{slug?: string, with_front?: bool, feeds?: bool, pages?: bool, ep_mask?: int}|bool', $options['rewrite'] );
	assertType( 'bool|string', $options['has_archive'] );
}
