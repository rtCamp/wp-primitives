<?php
/**
 * Abstract Post Type class.
 *
 * Provides a rich base for registering WordPress custom post types.
 *
 * Usage:
 *
 *   class FooPostType extends AbstractPostType {
 *       public static function get_slug(): string    { return 'foo'; }
 *       public function get_singular_label(): string { return __( 'Foo', 'text-domain' ); }
 *       public function get_plural_label(): string   { return __( 'Foos', 'text-domain' ); }
 *       public function get_menu_icon(): ?string { return null; }
 *   }
 *
 * @package rtCamp\WPPrimitives\Contracts\Abstracts
 * @since 1.0.0
 */

declare( strict_types = 1 );

namespace rtCamp\WPPrimitives\Contracts\Abstracts;

use rtCamp\WPPrimitives\Contracts\Interfaces\Registrable;

/**
 * Class - AbstractPostType
 *
 * The PostTypeArgs shape mirrors the `$args` shape of register_post_type() in php-stubs/wordpress-stubs:
 *
 * @phpstan-type PostTypeArgs array{
 *   label?: string,
 *   labels?: array<string, string>,
 *   description?: string,
 *   public?: bool,
 *   hierarchical?: bool,
 *   exclude_from_search?: bool,
 *   publicly_queryable?: bool,
 *   show_ui?: bool,
 *   show_in_menu?: bool|string,
 *   show_in_nav_menus?: bool,
 *   show_in_admin_bar?: bool,
 *   show_in_rest?: bool,
 *   rest_base?: string,
 *   rest_namespace?: string,
 *   rest_controller_class?: string,
 *   autosave_rest_controller_class?: string|bool,
 *   revisions_rest_controller_class?: string|bool,
 *   late_route_registration?: bool,
 *   menu_position?: int,
 *   menu_icon?: string,
 *   capability_type?: string|array{0: string, 1: string},
 *   capabilities?: array<string, string>,
 *   map_meta_cap?: bool,
 *   supports?: array<int|string, mixed>|false,
 *   register_meta_box_cb?: callable,
 *   taxonomies?: array<string>,
 *   has_archive?: bool|string,
 *   rewrite?: bool|array{
 *     slug?: string,
 *     with_front?: bool,
 *     feeds?: bool,
 *     pages?: bool,
 *     ep_mask?: int,
 *   },
 *   query_var?: string|bool,
 *   can_export?: bool,
 *   delete_with_user?: bool,
 *   template?: array<mixed>,
 *   template_lock?: string|false,
 * }
 */
abstract class AbstractPostType implements Registrable {
	/**
	 * Get the post type slug.
	 *
	 * @return lowercase-string&non-empty-string
	 */
	abstract public static function get_slug(): string;

	/**
	 * Get the singular label (e.g. "Article").
	 *
	 * Should be translated using `__()` or `_x()` functions.
	 */
	abstract public function get_singular_label(): string;

	/**
	 * Get the plural label (e.g. "Articles").
	 *
	 * Should be translated using `__()` or `_x()` functions.
	 */
	abstract public function get_plural_label(): string;

	/**
	 * Get the menu icon.
	 *
	 * Can be a Dashicons class ('dashicons-admin-post'), a base64-encoded SVG, a URL, or 'none' to leave it empty for CSS.
	 *
	 * When `null`, WordPress will use the default icon.
	 *
	 * @see https://developer.wordpress.org/resource/dashicons/
	 */
	public function get_menu_icon(): ?string {
		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'register' ] );
	}

	/**
	 * Register the post type.
	 */
	public function register(): void {
		$this->register_post_type();
		$this->register_taxonomies();
		$this->after_register();
	}

	/**
	 * Register the post type with WordPress.
	 */
	public function register_post_type(): void {
		register_post_type( static::get_slug(), $this->get_options() ); // phpcs:ignore WordPress.NamingConventions.ValidPostTypeSlug.NotStringLiteral
	}

	/**
	 * Associate the taxonomies from get_supported_taxonomies() with this post type.
	 */
	public function register_taxonomies(): void {
		foreach ( $this->get_supported_taxonomies() as $taxonomy ) {
			register_taxonomy_for_object_type( $taxonomy, static::get_slug() );
		}
	}

	/**
	 * Runs after the post type has been registered.
	 *
	 * Override to add any additional setup (e.g. flushing rewrite rules on first activation) without touching the registration logic.
	 */
	public function after_register(): void {}

	/**
	 * Get the full args array passed to register_post_type().
	 *
	 * To change a single option, override its helper method, such as get_editor_supports() or is_hierarchical(),
	 * or use get_custom_options().
	 *
	 * @return PostTypeArgs
	 */
	public function get_options(): array {
		$options = [
			'labels'            => $this->get_labels(),
			'public'            => true,
			'has_archive'       => true,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => false,
			'show_in_rest'      => true,
			'supports'          => $this->get_editor_supports(),
			'hierarchical'      => $this->is_hierarchical(),
		];

		$menu_icon = $this->get_menu_icon();
		if ( null !== $menu_icon ) {
			$options['menu_icon'] = $menu_icon;
		}

		$menu_position = $this->get_menu_position();
		if ( null !== $menu_position ) {
			$options['menu_position'] = $menu_position;
		}

		return array_merge( $options, $this->get_custom_options() );
	}

	/**
	 * Get extra options to merge into the register_post_type() args.
	 *
	 * Override to add or override any options not covered by the other helper methods.
	 *
	 * @return PostTypeArgs
	 */
	protected function get_custom_options(): array {
		return [];
	}

	/**
	 * Get the post type labels.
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
	 * Get the supported editor features.
	 *
	 * Override to add or remove entries (e.g. add 'custom-fields').
	 *
	 * @return list<string>
	 */
	public function get_editor_supports(): array {
		return [ 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'revisions' ];
	}

	/**
	 * Get taxonomy slugs to associate with this post type via
	 * register_taxonomy_for_object_type().
	 *
	 * @return list<string>
	 */
	public function get_supported_taxonomies(): array {
		return [];
	}

	/**
	 * Get the menu position for the post type.
	 *
	 * Return null to use the WordPress default.
	 */
	public function get_menu_position(): ?int {
		return null;
	}

	/**
	 * Whether this post type is hierarchical (like pages).
	 */
	public function is_hierarchical(): bool {
		return false;
	}
}
