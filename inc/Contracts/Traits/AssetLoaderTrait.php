<?php
/**
 * Asset loader trait.
 *
 * Registers WordPress scripts, styles, script modules and block manifests from
 * inside a class. Use AssetLoader instead when other classes need the loader.
 *
 * @package rtCamp\WPPrimitives\Contracts\Traits
 *
 * @since 2.3.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Traits;

/**
 * Trait - AssetLoaderTrait
 */
trait AssetLoaderTrait {
	/**
	 * Base directory path (plugin or theme root).
	 *
	 * @var string
	 */
	protected string $base_dir;

	/**
	 * Base URL (plugin or theme root URL).
	 *
	 * @var string
	 */
	protected string $base_url;

	/**
	 * Built assets directory, relative to the base directory. No surrounding slashes.
	 *
	 * @var string
	 */
	protected string $assets_dir;

	/**
	 * Text domain for script translations, or null to skip them.
	 *
	 * @var ?string
	 */
	private ?string $asset_text_domain = null;

	/**
	 * Absolute path to the script translation files, or '' for the default WordPress lookup.
	 *
	 * @var string
	 */
	private string $asset_languages_path = '';

	/**
	 * Set where assets are loaded from. Call this before registering any asset.
	 *
	 * @param string  $base_dir      Base directory path (plugin or theme root).
	 * @param string  $base_url      Base URL (plugin or theme root URL).
	 * @param string  $assets_dir    Built assets directory, relative to the base directory.
	 * @param ?string $text_domain   Optional. Text domain for script translations. Null to skip them.
	 * @param ?string $languages_dir Optional. Script translation files directory, relative to the base directory. Null for the default WordPress lookup.
	 */
	protected function configure_asset_loader( string $base_dir, string $base_url, string $assets_dir, ?string $text_domain = null, ?string $languages_dir = null ): void {
		$this->base_dir   = '' !== $base_dir ? trailingslashit( $base_dir ) : '';
		$this->base_url   = '' !== $base_url ? trailingslashit( $base_url ) : '';
		$this->assets_dir = $assets_dir;

		$this->asset_text_domain    = $text_domain;
		$this->asset_languages_path = null !== $languages_dir ? $this->base_dir . untrailingslashit( $languages_dir ) : '';
	}

	/**
	 * Whether an asset file exists under this loader's base + assets directory.
	 *
	 * @param string $filename  Asset path relative to the assets directory, excluding the extension.
	 * @param string $extension Asset file extension (e.g. 'js', 'css').
	 *
	 * @return bool True if the asset file exists. Always false when the filename contains `..`.
	 */
	protected function has_asset( string $filename, string $extension ): bool {
		// get_asset_meta() relies on this check before a manifest is required.
		if ( str_contains( $filename, '..' ) ) {
			return false;
		}

		$base = $this->base_dir . untrailingslashit( $this->assets_dir );

		return file_exists( sprintf( '%s/%s.%s', $base, $filename, $extension ) );
	}

	/**
	 * Build the public URL for an asset from the base URL and assets directory.
	 *
	 * @param string $filename  Path of the asset relative to the assets directory, excluding the extension.
	 * @param string $extension Asset extension (e.g. 'js', 'css').
	 *
	 * @return non-empty-string Absolute asset URL.
	 */
	private function asset_src( string $filename, string $extension ): string {
		return sprintf(
			'%s/%s.%s',
			$this->base_url . untrailingslashit( $this->assets_dir ),
			$filename,
			$extension
		);
	}

	/**
	 * Resolve the effective dependencies and version for a registration.
	 *
	 * @param array{version: string, dependencies?: array<int, non-empty-string>} $meta Resolved asset metadata.
	 * @param array<non-empty-string>                                             $deps Caller dependencies (empty to inherit).
	 * @param ?string                                                             $ver  Caller version (null to inherit).
	 *
	 * @return array{0: array<non-empty-string>, 1: string|false} Tuple of [ dependencies, version ].
	 */
	private function resolve_deps_and_version( array $meta, array $deps, ?string $ver ): array {
		$resolved_deps    = empty( $deps ) ? ( $meta['dependencies'] ?? [] ) : $deps;
		$resolved_version = $ver ?? $meta['version'];

		return [
			$resolved_deps,
			empty( $resolved_version ) ? false : $resolved_version,
		];
	}

	/**
	 * Register a block collection from its manifest file.
	 *
	 * @param string $block_path    Relative path to the block collection. E.g. `build/blocks`.
	 * @param string $manifest_file Path to the manifest file, relative to the base directory. E.g. `build/blocks-manifest.php`.
	 */
	protected function register_block_manifest( string $block_path, string $manifest_file ): void {
		$manifest_path = $this->base_dir . $manifest_file;
		if ( ! file_exists( $manifest_path ) ) {
			_doing_it_wrong(
				static::class,
				esc_html__( 'Block manifest file is missing. Blocks will not be registered.', 'wp-primitives' ),
				'1.0.0'
			);
			return;
		}

		wp_register_block_types_from_metadata_collection( $this->base_dir . $block_path, $manifest_path );
	}

	/**
	 * Register a script, and its translations if a text domain is set and it depends on wp-i18n.
	 *
	 * @param non-empty-string   $handle   Name of the script. Should be unique.
	 * @param string             $filename Path of the script relative to the assets directory, excluding the .js extension.
	 * @param non-empty-string[] $deps     Optional. Registered script handles this depends on. Inherited from the asset file if empty.
	 * @param ?string            $ver      Optional. Version string. Inherited from the asset file (or filemtime) if null.
	 * @param bool|array         $args     Optional. Whether to load the script in the footer, or the $args array for wp_register_script(). An array loads in the footer unless it sets `in_footer` to false.
	 *
	 * @phpstan-param bool|array{
	 *   in_footer?: bool,
	 *   strategy?: 'async'|'defer',
	 *   fetchpriority?: 'low'|'auto'|'high',
	 *   module_dependencies?: array<non-empty-string|array{id: non-empty-string, ...}>,
	 * } $args
	 *
	 * @return bool True on success; false if the asset file is missing.
	 */
	protected function register_script( string $handle, string $filename, array $deps = [], ?string $ver = null, bool|array $args = true ): bool {
		$meta = $this->get_asset_meta( $filename, 'js' );

		if ( null === $meta ) {
			return false;
		}

		[ $deps, $version ] = $this->resolve_deps_and_version( $meta, $deps, $ver );

		if ( is_array( $args ) && ! isset( $args['in_footer'] ) ) {
			$args += [ 'in_footer' => true ];
		}

		$registered = wp_register_script(
			$handle,
			$this->asset_src( $filename, 'js' ),
			$deps,
			$version,
			$args
		);

		// wp_set_script_translations() adds wp-i18n as a dependency, so skip scripts that don't use it.
		if ( $registered && null !== $this->asset_text_domain && in_array( 'wp-i18n', $deps, true ) ) {
			wp_set_script_translations( $handle, $this->asset_text_domain, $this->asset_languages_path );
		}

		return $registered;
	}

	/**
	 * Register a CSS stylesheet.
	 *
	 * @param non-empty-string   $handle   Name of the stylesheet. Should be unique.
	 * @param string             $filename Path of the stylesheet relative to the assets directory, excluding the .css extension.
	 * @param non-empty-string[] $deps     Optional. Registered stylesheet handles this depends on. Inherited from the asset file if empty.
	 * @param ?string            $ver      Optional. Version string. Inherited from the asset file (or filemtime) if null.
	 * @param string             $media    Optional. The media for which this stylesheet has been defined.
	 *
	 * @return bool True on success; false if the asset file is missing.
	 */
	protected function register_style( string $handle, string $filename, array $deps = [], ?string $ver = null, string $media = 'all' ): bool {
		$meta = $this->get_asset_meta( $filename, 'css' );

		if ( null === $meta ) {
			return false;
		}

		[ $deps, $version ] = $this->resolve_deps_and_version( $meta, $deps, $ver );

		return wp_register_style(
			$handle,
			$this->asset_src( $filename, 'css' ),
			$deps,
			$version,
			$media
		);
	}

	/**
	 * Register a script module.
	 *
	 * @param string                                                $handle   Name of the script module. Should be unique.
	 * @param string                                                $filename Path of the module relative to the assets directory, excluding the .js extension.
	 * @param array<int, string|array{id: string, import?: string}> $deps     Optional. Module dependencies, each a module ID string or an [id, import] array. Inherited from the asset file if empty.
	 * @param ?string                                               $ver      Optional. Version string. Inherited from the asset file (or filemtime) if null.
	 * @param array                                                 $args     Optional. The $args array for wp_register_script_module().
	 *
	 * @phpstan-param array{
	 *   in_footer?: bool,
	 *   fetchpriority?: 'low'|'auto'|'high',
	 * } $args
	 *
	 * @return bool False if the asset file is missing, otherwise true. wp_register_script_module()
	 *              returns void, so a failure after the file check is not reported.
	 */
	protected function register_script_module( string $handle, string $filename, array $deps = [], ?string $ver = null, array $args = [] ): bool {
		$meta = $this->get_asset_meta( $filename, 'js' );

		if ( null === $meta ) {
			return false;
		}

		$module_deps = empty( $deps ) ? ( $meta['dependencies'] ?? [] ) : $deps;

		// wp_register_script_module() expects each dependency as an [id, import] array.
		$module_deps = array_map(
			static fn ( string|array $dep ): array => is_array( $dep ) ? $dep : [ 'id' => $dep ],
			$module_deps
		);

		$version = $ver ?? $meta['version'];

		wp_register_script_module(
			$handle,
			$this->asset_src( $filename, 'js' ),
			$module_deps,
			empty( $version ) ? false : $version,
			$args
		);

		return true;
	}

	/**
	 * Resolve asset metadata for an asset by name (relative path + extension).
	 *
	 * Triggers a _doing_it_wrong() notice when the asset file is missing. The
	 * `.asset.php` manifest is optional; see {@see AssetLoaderTrait::read_asset_manifest()}.
	 *
	 * @param string $filename  Asset path relative to the assets directory, excluding the extension.
	 * @param string $extension Asset file extension (e.g. 'js', 'css').
	 *
	 * @return array{version: string, dependencies?: array<int, non-empty-string>}|null Metadata, or null if the asset file is missing or the filename contains `..`.
	 */
	private function get_asset_meta( string $filename, string $extension ): ?array {
		$base          = $this->base_dir . untrailingslashit( $this->assets_dir );
		$manifest_file = sprintf( '%s/%s.asset.php', $base, $filename );
		$asset_file    = sprintf( '%s/%s.%s', $base, $filename, $extension );

		if ( ! $this->has_asset( $filename, $extension ) ) {
			_doing_it_wrong(
				static::class,
				sprintf(
					/* translators: 1: The asset filename. 2: The asset extension. */
					esc_html__( 'Asset file "%1$s.%2$s" is missing. The asset will not be registered.', 'wp-primitives' ),
					esc_html( $filename ),
					esc_html( $extension )
				),
				'1.0.0'
			);
			return null;
		}

		return $this->read_asset_manifest( $manifest_file, $asset_file );
	}

	/**
	 * Read an optional `.asset.php` manifest, falling back to the asset's filemtime.
	 *
	 * An invalid manifest triggers a _doing_it_wrong() notice and is ignored.
	 *
	 * @param string $manifest_file Absolute path to the `.asset.php` manifest.
	 * @param string $asset_file    Absolute path to the asset file the version falls back to.
	 *
	 * @return array{version: string, dependencies?: array<int, non-empty-string>} Metadata (dependencies + version).
	 */
	private function read_asset_manifest( string $manifest_file, string $asset_file ): array {
		if ( file_exists( $manifest_file ) ) {
			// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- Existence checked above.
			$meta = require $manifest_file;

			if ( ! is_array( $meta ) ) {
				_doing_it_wrong(
					static::class,
					sprintf(
						/* translators: %s: The asset manifest path. */
						esc_html__( 'Asset manifest "%s" is invalid; the file modification time will be used as the version.', 'wp-primitives' ),
						esc_html( $manifest_file )
					),
					'1.0.0'
				);
				$meta = [ 'dependencies' => [] ];
			}
		} else {
			$meta = [ 'dependencies' => [] ];
		}

		if ( ! isset( $meta['version'] ) ) {
			$meta['version'] = (string) filemtime( $asset_file );
		}

		return $meta;
	}
}
