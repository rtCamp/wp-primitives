<?php
/**
 * Asset loader tests.
 *
 * @package rtCamp\WPPrimitives\Tests\Integration
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\Integration;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use rtCamp\WPPrimitives\AssetLoader;
use rtCamp\WPPrimitives\Tests\TestCase;

final class AssetLoaderTest extends TestCase {
	private string $temp_dir;

	private string $base_url = 'https://example.test/theme';

	private AssetLoader $loader;

	public function set_up(): void {
		parent::set_up();

		// WP_UnitTestCase does not reset these registries between tests.
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
		$this->reset_script_modules();

		$this->temp_dir = sys_get_temp_dir() . '/wp-primitives-asset-loader-' . str_replace( '.', '', uniqid( '', true ) );
		mkdir( $this->temp_dir, 0777, true );

		$this->loader = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build' );
	}

	public function tear_down(): void {
		if ( is_dir( $this->temp_dir ) ) {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $this->temp_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::CHILD_FIRST
			);

			foreach ( $iterator as $file ) {
				$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
			}

			rmdir( $this->temp_dir );
		}

		parent::tear_down();
	}

	public function test_register_script_builds_src_and_reads_manifest(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );
		$this->write_asset(
			'assets/build/js/app.asset.php',
			'<?php return ["dependencies" => ["wp-dom"], "version" => "v1"];'
		);

		$this->assertTrue( $this->loader->register_script( 'app', 'js/app' ) );

		$script = $this->registered_script( 'app' );
		$this->assertNotNull( $script );
		$this->assertSame( 'https://example.test/theme/assets/build/js/app.js', $script->src );
		$this->assertSame( [ 'wp-dom' ], $script->deps );
		$this->assertSame( 'v1', $script->ver );
		// in_footer defaults to true, which puts the script in footer group 1.
		$this->assertSame( 1, $script->extra['group'] ?? null );
	}

	public function test_register_script_in_footer_boolean_still_works(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$this->loader->register_script( 'head', 'js/app', [], null, false );
		$this->loader->register_script( 'footer', 'js/app', [], null, true );

		$this->assertArrayNotHasKey( 'group', $this->registered_script( 'head' )->extra );
		$this->assertSame( 1, $this->registered_script( 'footer' )->extra['group'] ?? null );
	}

	public function test_register_script_passes_args_and_defaults_to_the_footer(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$this->assertTrue( $this->loader->register_script( 'app', 'js/app', args: [ 'strategy' => 'defer' ] ) );

		$script = $this->registered_script( 'app' );
		$this->assertSame( 'defer', $script->extra['strategy'] ?? null );
		$this->assertSame( 1, $script->extra['group'] ?? null );
	}

	public function test_register_script_args_can_opt_out_of_the_footer(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$this->loader->register_script( 'app', 'js/app', args: [ 'in_footer' => false ] );

		$this->assertArrayNotHasKey( 'group', $this->registered_script( 'app' )->extra );
	}

	public function test_fetchpriority_reaches_scripts_and_modules(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$this->loader->register_script( 'app', 'js/app', args: [ 'fetchpriority' => 'low' ] );
		$this->loader->register_script_module( '@my/app', 'js/app', args: [ 'fetchpriority' => 'low' ] );

		$this->assertSame( 'low', $this->registered_script( 'app' )->extra['fetchpriority'] ?? null );
		$this->assertSame( 'low', $this->registered_script_module( '@my/app' )['fetchpriority'] ?? null );
	}

	public function test_script_translations_are_set_when_the_script_uses_wp_i18n(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$loader = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build', 'my-plugin', 'languages/' );
		$loader->register_script( 'app', 'js/app', [ 'wp-i18n' ] );

		$script = $this->registered_script( 'app' );
		$this->assertSame( 'my-plugin', $script->textdomain );
		$this->assertSame( $this->temp_dir . '/languages', $script->translations_path );
	}

	public function test_script_translations_use_the_default_location_without_a_languages_dir(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$loader = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build', 'my-plugin' );
		$loader->register_script( 'app', 'js/app', [ 'wp-i18n' ] );

		$script = $this->registered_script( 'app' );
		$this->assertSame( 'my-plugin', $script->textdomain );
		$this->assertSame( '', $script->translations_path );
	}

	public function test_script_translations_are_skipped_when_not_needed(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$loader = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build', 'my-plugin' );
		$loader->register_script( 'no-i18n', 'js/app' );
		$this->loader->register_script( 'no-domain', 'js/app', [ 'wp-i18n' ] );

		$this->assertNull( $this->registered_script( 'no-i18n' )->textdomain );
		$this->assertNotContains( 'wp-i18n', $this->registered_script( 'no-i18n' )->deps );
		$this->assertNull( $this->registered_script( 'no-domain' )->textdomain );
	}

	public function test_registering_an_existing_handle_keeps_its_translations(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );

		$first  = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build', 'first' );
		$second = new AssetLoader( $this->temp_dir, $this->base_url, 'assets/build', 'second' );

		$this->assertTrue( $first->register_script( 'app', 'js/app', [ 'wp-i18n' ] ) );
		$this->assertFalse( $second->register_script( 'app', 'js/app', [ 'wp-i18n' ] ) );
		$this->assertSame( 'first', $this->registered_script( 'app' )->textdomain );
	}

	public function test_register_style_builds_src_and_reads_manifest(): void {
		$this->write_asset( 'assets/build/css/app.css', '.a{}' );
		$this->write_asset(
			'assets/build/css/app.asset.php',
			'<?php return ["dependencies" => ["wp-components"], "version" => "v2"];'
		);

		$this->assertTrue( $this->loader->register_style( 'app', 'css/app' ) );

		$style = $this->registered_style( 'app' );
		$this->assertNotNull( $style );
		$this->assertSame( 'https://example.test/theme/assets/build/css/app.css', $style->src );
		$this->assertSame( [ 'wp-components' ], $style->deps );
		$this->assertSame( 'v2', $style->ver );
		// Media is stored on the dependency's args.
		$this->assertSame( 'all', $style->args );
	}

	public function test_register_script_module_maps_dependencies_to_id_form(): void {
		$this->write_asset( 'assets/build/js/module.js', 'export default 1;' );
		$this->write_asset(
			'assets/build/js/module.asset.php',
			'<?php return ["dependencies" => ["@wordpress/interactivity"], "version" => "v3"];'
		);

		$this->assertTrue( $this->loader->register_script_module( '@my/module', 'js/module' ) );

		$module = $this->registered_script_module( '@my/module' );
		$this->assertNotNull( $module );
		$this->assertSame( 'https://example.test/theme/assets/build/js/module.js', $module['src'] );
		$this->assertSame( 'v3', $module['version'] );
		// WordPress normalises each dependency to an id/import pair, with import defaulting to static.
		$this->assertSame(
			[
				[
					'id'     => '@wordpress/interactivity',
					'import' => 'static',
				],
			],
			$module['dependencies']
		);
	}

	public function test_register_script_module_accepts_string_and_array_dependencies(): void {
		$this->write_asset( 'assets/build/js/module.js', 'export default 1;' );

		$this->loader->register_script_module(
			'@my/module',
			'js/module',
			[
				'@wordpress/interactivity',
				[
					'id'     => '@wordpress/blocks',
					'import' => 'dynamic',
				],
			]
		);

		$module = $this->registered_script_module( '@my/module' );
		$this->assertNotNull( $module );
		$this->assertSame(
			[
				[
					'id'     => '@wordpress/interactivity',
					'import' => 'static',
				],
				[
					'id'     => '@wordpress/blocks',
					'import' => 'dynamic',
				],
			],
			$module['dependencies']
		);
	}

	public function test_explicit_deps_and_version_override_manifest(): void {
		$this->write_asset( 'assets/build/js/app.js', 'console.log(1);' );
		$this->write_asset(
			'assets/build/js/app.asset.php',
			'<?php return ["dependencies" => ["wp-dom"], "version" => "v1"];'
		);

		$this->loader->register_script( 'app', 'js/app', [ 'jquery' ], 'custom-ver' );

		$script = $this->registered_script( 'app' );
		$this->assertNotNull( $script );
		$this->assertSame( [ 'jquery' ], $script->deps );
		$this->assertSame( 'custom-ver', $script->ver );
	}

	public function test_missing_asset_file_warns_and_does_not_register(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		$this->assertFalse( $this->loader->register_script( 'missing', 'js/missing' ) );
		$this->assertNull( $this->registered_script( 'missing' ) );
	}

	public function test_manifest_is_optional_and_version_falls_back_to_filemtime(): void {
		$this->write_asset( 'assets/build/css/app.css', '.a{}' );

		$this->assertTrue( $this->loader->register_style( 'app', 'css/app' ) );

		$style = $this->registered_style( 'app' );
		$this->assertNotNull( $style );
		$this->assertSame( [], $style->deps );
		$this->assertIsString( $style->ver );
		$this->assertNotSame( '', $style->ver );
	}

	public function test_invalid_manifest_is_ignored_and_falls_back_to_filemtime(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		$this->write_asset( 'assets/build/css/app.css', '.a{}' );
		$this->write_asset( 'assets/build/css/app.asset.php', '<?php return "not-an-array";' );

		$this->assertTrue( $this->loader->register_style( 'app', 'css/app' ) );

		$style = $this->registered_style( 'app' );
		$this->assertNotNull( $style );
		$this->assertSame( [], $style->deps );
		$this->assertIsString( $style->ver );
		$this->assertNotSame( '', $style->ver );
	}

	public function test_register_block_manifest_registers_collection(): void {
		$this->write_asset(
			'build/blocks/example/block.json',
			'{"$schema":"https://schemas.wp.org/trunk/block.json","apiVersion":3,"name":"wp-primitives/example","title":"Example","category":"widgets"}'
		);
		$this->write_asset(
			'build/blocks-manifest.php',
			'<?php return ["example" => ["name" => "wp-primitives/example", "title" => "Example", "category" => "widgets", "apiVersion" => 3]];'
		);

		$this->loader->register_block_manifest( 'build/blocks', 'build/blocks-manifest.php' );

		$this->assertTrue(
			\WP_Block_Type_Registry::get_instance()->is_registered( 'wp-primitives/example' )
		);

		\WP_Block_Type_Registry::get_instance()->unregister( 'wp-primitives/example' );
	}

	public function test_missing_block_manifest_warns_and_skips_registration(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		$this->loader->register_block_manifest( 'build/blocks', 'build/blocks-manifest.php' );

		$this->assertFalse(
			\WP_Block_Type_Registry::get_instance()->is_registered( 'wp-primitives/example' )
		);
	}

	public function test_missing_style_file_warns_and_does_not_register(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		$this->assertFalse( $this->loader->register_style( 'missing', 'css/missing' ) );
		$this->assertNull( $this->registered_style( 'missing' ) );
	}

	public function test_missing_script_module_file_warns_and_returns_false(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		$this->assertFalse( $this->loader->register_script_module( '@my/missing', 'js/missing' ) );
	}

	public function test_register_script_rejects_path_traversal_in_filename(): void {
		$this->setExpectedIncorrectUsage( AssetLoader::class );

		// Both files exist, so only the `..` check stops the manifest from being required.
		$this->write_asset( 'assets/build/js/app.js', '' );
		$this->write_asset( 'outside.js', '' );
		$this->write_asset( 'outside.asset.php', '<?php throw new \RuntimeException( "Manifest outside the assets directory was loaded." );' );

		$this->assertFalse( $this->loader->register_script( 'evil', '../../outside' ) );
		$this->assertNull( $this->registered_script( 'evil' ) );
	}

	public function test_has_asset_rejects_path_traversal_in_the_filename(): void {
		$this->write_asset( 'assets/build/js/real.js', '' );
		$this->write_asset( 'outside.js', '' );

		$this->assertTrue( $this->loader->has_asset( 'js/real', 'js' ) );
		$this->assertFalse( $this->loader->has_asset( '../../outside', 'js' ) );
	}

	/**
	 * Clear the script modules registry between tests.
	 */
	private function reset_script_modules(): void {
		$modules  = wp_script_modules();
		$property = new \ReflectionProperty( $modules, 'registered' );
		$property->setValue( $modules, [] );
	}

	private function write_asset( string $relative_path, string $contents ): void {
		$file      = trailingslashit( $this->temp_dir ) . $relative_path;
		$directory = dirname( $file );

		if ( ! is_dir( $directory ) ) {
			mkdir( $directory, 0777, true );
		}

		file_put_contents( $file, $contents );
	}
}
