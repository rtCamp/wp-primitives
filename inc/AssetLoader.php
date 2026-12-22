<?php
/**
 * Asset loader.
 *
 * Registers scripts, styles, script modules and block manifests. Scripts, styles
 * and modules are named relative to the assets directory, with dependencies and
 * version read from the sibling `*.asset.php` when present. Block manifest paths
 * are relative to the base directory.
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
	 * @param string  $base_dir      Base directory path (plugin or theme root).
	 * @param string  $base_url      Base URL (plugin or theme root URL).
	 * @param string  $assets_dir    Built assets directory, relative to the base directory.
	 * @param ?string $text_domain   Optional. Text domain for script translations. Null to skip them.
	 * @param ?string $languages_dir Optional. Script translation files directory, relative to the base directory. Null for the default WordPress lookup.
	 */
	public function __construct( string $base_dir, string $base_url, string $assets_dir, ?string $text_domain = null, ?string $languages_dir = null ) {
		$this->configure_asset_loader( $base_dir, $base_url, $assets_dir, $text_domain, $languages_dir );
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
