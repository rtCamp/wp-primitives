<?php
/**
 * PHPStan type tests for AssetLoader handles.
 *
 * Analysed by PHPStan only; never executed.
 *
 * @package rtCamp\WPPrimitives\Tests\PHPStan
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Tests\PHPStan;

use rtCamp\WPPrimitives\AssetLoader;
use function PHPStan\Testing\assertType;

final class PrefixedAssets extends AssetLoader {
	public const HANDLE_PREFIX = 'my-plugin-';

	public function register_assets(): void {
		$this->register_script( $this->handle( 'frontend' ), 'js/main' );
		$this->register_style( $this->handle( 'frontend' ), 'css/main' );
	}
}

final class UnprefixedAssets extends AssetLoader {
	public const HANDLE_PREFIX = '';
}

assertType( 'non-empty-string', ( new PrefixedAssets( '', '', '' ) )->handle( 'frontend' ) );
assertType( 'non-empty-string', ( new UnprefixedAssets( '', '', '' ) )->handle( 'frontend' ) );
