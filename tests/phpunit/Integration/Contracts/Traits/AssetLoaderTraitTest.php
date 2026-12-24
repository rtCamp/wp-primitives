<?php
/**
 * Tests for the AssetLoaderTrait trait.
 *
 * AssetLoaderTest covers the registration behavior through AssetLoader.
 *
 * @package rtCamp\WPPrimitives\Tests\Integration
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\Integration\Contracts\Traits;

use rtCamp\WPPrimitives\Tests\Fixtures\TraitAssets;
use rtCamp\WPPrimitives\Tests\TestCase;

final class AssetLoaderTraitTest extends TestCase {
	private string $temp_dir;

	public function set_up(): void {
		parent::set_up();

		// WP_UnitTestCase does not reset this registry between tests.
		$GLOBALS['wp_scripts'] = null;

		$this->temp_dir = sys_get_temp_dir() . '/wp-primitives-asset-trait-' . str_replace( '.', '', uniqid( '', true ) );
		mkdir( $this->temp_dir . '/build', 0777, true );
		file_put_contents( $this->temp_dir . '/build/app.js', 'console.log(1);' );
	}

	public function tear_down(): void {
		unlink( $this->temp_dir . '/build/app.js' );
		rmdir( $this->temp_dir . '/build' );
		rmdir( $this->temp_dir );

		parent::tear_down();
	}

	public function test_a_class_can_register_assets_without_extending_asset_loader(): void {
		$assets = new TraitAssets( $this->temp_dir, 'https://example.test/plugin', 'build' );

		$assets->register_assets();

		$script = $this->registered_script( 'trait-app' );
		$this->assertNotNull( $script );
		$this->assertSame( 'https://example.test/plugin/build/app.js', $script->src );
	}

	public function test_loader_methods_are_not_public_on_the_using_class(): void {
		$assets = new TraitAssets( $this->temp_dir, 'https://example.test/plugin', 'build' );

		$this->assertFalse( is_callable( [ $assets, 'register_script' ] ) );
	}
}
