<?php
/**
 * Asset loader.
 *
 * Registers WordPress scripts, styles, script modules and block manifests.
 * Consumers extend it or hold an instance.
 *
 * Assets are registered by name relative to the assets directory passed to the
 * constructor. The source URL is built from the base URL, and the dependencies
 * and version are read from the sibling `*.asset.php` manifest.
 *
 * @package rtCamp\WPPrimitives
 *
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives;

use rtCamp\WPPrimitives\Contracts\Traits\AssetLoaderTrait;

/**
 * Class AssetLoader
 *
 * @since 1.0.0
 */
class AssetLoader {

	use AssetLoaderTrait {
		has_asset as public;
		register_block_manifest as public;
		register_script as public;
		register_script_module as public;
		register_style as public;
	}

	/**
	 * Asset handle prefix used by handle().
	 *
	 * Subclasses override it to namespace their handles.
	 */
	public const HANDLE_PREFIX = 'wp-primitives-';

	/**
	 * Constructor.
	 *
	 * @param string $base_dir   Base directory path (plugin or theme root).
	 * @param string $base_url   Base URL (plugin or theme root URL).
	 * @param string $assets_dir Built assets directory, relative to the base directory.
	 */
	public function __construct( string $base_dir, string $base_url, string $assets_dir ) {
		$this->configure_asset_loader( $base_dir, $base_url, $assets_dir );
	}

	/**
	 * Get the built assets directory (relative to the base directory).
	 *
	 * @return string Assets directory.
	 */
	public function get_assets_dir(): string {
		return $this->assets_dir;
	}

	/**
	 * Prefix a short name with HANDLE_PREFIX to form an asset handle.
	 *
	 * @param non-empty-string $name Short handle name.
	 *
	 * @return non-empty-string Prefixed handle.
	 */
	public function handle( string $name ): string {
		return static::HANDLE_PREFIX . $name;
	}

	/**
	 * Get the base directory path (trailing-slashed, or '' if unset).
	 *
	 * @return string Base directory.
	 */
	public function get_base_dir(): string {
		return $this->base_dir;
	}
}
