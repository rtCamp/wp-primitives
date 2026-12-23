<?php
/**
 * PHPStan type tests for TemplateLoader.
 *
 * @package rtCamp\WPPrimitives\Tests\PHPStan
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\PHPStan;

use rtCamp\WPPrimitives\TemplateLoader;

/**
 * Passes a plain string slug through to the loader, as the theme-elementary helpers do.
 */
final class TemplateHelperFixture {
	/**
	 * Constructor.
	 *
	 * @param TemplateLoader $templates Template loader.
	 */
	public function __construct( private TemplateLoader $templates ) {}

	/**
	 * Render a template part.
	 *
	 * @param string $slug Template slug.
	 */
	public function render( string $slug ): void {
		$this->templates->render( $slug );
	}

	/**
	 * Get a rendered template part.
	 *
	 * @param string $slug Template slug.
	 */
	public function get( string $slug ): string {
		return $this->templates->get( $slug );
	}

	/**
	 * Locate a template part.
	 *
	 * @param string $slug Template slug.
	 */
	public function locate( string $slug ): string|false {
		return $this->templates->locate( $slug );
	}
}
