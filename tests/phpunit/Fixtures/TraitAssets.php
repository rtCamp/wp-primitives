<?php
/**
 * Fixture that registers assets through AssetLoaderTrait.
 *
 * @package rtCamp\WPPrimitives\Tests\Fixtures
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\Fixtures;

use rtCamp\WPPrimitives\Contracts\Traits\AssetLoaderTrait;

final class TraitAssets {

	use AssetLoaderTrait;

	public function __construct( string $base_dir, string $base_url, string $assets_dir ) {
		$this->configure_asset_loader( $base_dir, $base_url, $assets_dir );
	}

	public function register_assets(): void {
		$this->register_script( 'trait-app', 'app' );
	}
}
