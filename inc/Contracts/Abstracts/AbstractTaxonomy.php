<?php
/**
 * Abstract Taxonomy class.
 *
 * Provides a rich base for registering WordPress custom taxonomies.
 *
 * Usage:
 *
 *   class FooTaxonomy extends AbstractTaxonomy {
 *       public static function get_slug(): string         { return 'foo'; }
 *       public static function get_object_types(): array  { return [ 'post' ]; }
 *       public function get_singular_label(): string      { return __( 'Foo', 'text-domain' ); }
 *       public function get_plural_label(): string        { return __( 'Foos', 'text-domain' ); }
 *   }
 *
 * @package rtCamp\WPPrimitives\Contracts\Abstracts
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Abstracts;

use rtCamp\WPPrimitives\Contracts\Interfaces\Registrable;

/**
 * Class - AbstractTaxonomy
 *
 * The `TaxonomyArgs` shape mirrors the `$args` shape of register_taxonomy() in php-stubs/wordpress-stubs.
 *
 * @phpstan-type TaxonomyArgs array{
 *   labels?: array<string, string>,
 *   description?: string,
 *   public?: bool,
 *   publicly_queryable?: bool,
 *   hierarchical?: bool,
 *   show_ui?: bool,
 *   show_in_menu?: bool,
 *   show_in_nav_menus?: bool,
 *   show_in_rest?: bool,
 *   rest_base?: string,
 *   rest_namespace?: string,
 *   rest_controller_class?: string,
 *   show_tagcloud?: bool,
 *   show_in_quick_edit?: bool,
 *   show_admin_column?: bool,
 *   meta_box_cb?: bool|callable,
 *   meta_box_sanitize_cb?: callable,
 *   capabilities?: array{
 *     manage_terms?: string,
 *     edit_terms?: string,
 *     delete_terms?: string,
 *     assign_terms?: string,
 *   },
 *   rewrite?: bool|array{
 *     slug?: string,
 *     with_front?: bool,
 *     hierarchical?: bool,
 *     ep_mask?: int,
 *   },
 *   query_var?: string|bool,
 *   update_count_callback?: callable,
 *   default_term?: string|array{
 *     name?: string,
 *     slug?: string,
 *     description?: string,
 *   },
 *   sort?: bool,
 *   args?: array<string, mixed>,
 * }
 */
abstract class AbstractTaxonomy implements Registrable {
	/**
	 * Get the taxonomy slug.
	 *
	 * @return lowercase-string&non-empty-string
	 */
	abstract public static function get_slug(): string;

	/**
	 * Get the object types associated with the taxonomy.
	 *
	 * These are usually the post types.
	 *
	 * @return list<lowercase-string&non-empty-string>
	 */
	abstract public static function get_object_types(): array;

	/**
	 * Get the singular label (e.g. "Genre").
	 *
	 * Should be translated using `__()` or `_x()` functions.
	 */
	abstract public function get_singular_label(): string;

	/**
	 * Get the plural label (e.g. "Genres").
	 *
	 * Should be translated using `__()` or `_x()` functions.
	 */
	abstract public function get_plural_label(): string;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'register' ] );
	}

	/**
	 * Register the taxonomy.
	 */
	public function register(): void {
		$this->register_taxonomy();
		$this->after_register();
	}

	/**
	 * Register the taxonomy with WordPress.
	 */
	public function register_taxonomy(): void {
		register_taxonomy( static::get_slug(), static::get_object_types(), $this->get_options() );
	}

	/**
	 * Runs after the taxonomy has been registered.
	 *
	 * Override to add any additional setup without touching the registration logic.
	 */
	public function after_register(): void {}

	/**
	 * Get the full args array passed to register_taxonomy().
	 *
	 * To change a single option, override its helper method, such as
	 * is_hierarchical() or get_labels(), or use get_custom_options().
	 *
	 * @return TaxonomyArgs
	 */
	public function get_options(): array {
		$options = [
			'labels'            => $this->get_labels(),
			'hierarchical'      => $this->is_hierarchical(),
			'public'            => true,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
		];

		return array_merge( $options, $this->get_custom_options() );
	}

	/**
	 * Get extra options to merge into the register_taxonomy() args.
	 *
	 * Override to add or override any options not covered by the other helper methods.
	 *
	 * @return TaxonomyArgs
	 */
	protected function get_custom_options(): array {
		return [];
	}

	/**
	 * Get the taxonomy labels.
	 *
	 * Override to add more labels or customise as needed.
	 *
	 * @return array<string, string>
	 */
	public function get_labels(): array {
		return [
			'name'          => $this->get_plural_label(),
			'singular_name' => $this->get_singular_label(),
		];
	}

	/**
	 * Whether this taxonomy is hierarchical (like categories).
	 */
	public function is_hierarchical(): bool {
		return false;
	}
}
