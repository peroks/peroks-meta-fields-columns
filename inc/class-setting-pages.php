<?php
/**
 * A helper class for creating simple settings pages.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * A helper class for creating simple settings pages.
 */
class Setting_Pages {
	/**
	 * An array of registered setting page instances.
	 *
	 * @var static[]
	 */
	protected static array $instances = [];

	/**
	 * The slug name of the settings page.
	 */
	public string $slug;

	/**
	 * The settings page arguments.
	 *
	 * @var array{
	 *   'menu_type': string,
	 *   'menu_title': string,
	 *   'page_title': string,
	 *   'page_description': string,
	 *   'parent_slug': string,
	 *   'form_action': string,
	 *   'capability': string,
	 *   'load_page_callback': callable|null,
	 *   'show_page_callback': callable,
	 *   'icon_url': string,
	 *   'position': int|null,
	 *   'plugin_basename': string,
	 * } $args
	 */
	public array $args;

	/**
	 * Registers a settings page and returns its instance.
	 *
	 * Register the page's settings with `register_setting()` during the `init` action at the latest, so their default
	 * values are in place BEFORE they are used with `get_option()` elsewhere in your code.
	 *
	 * The registered settings are not only used in the admin area but also
	 * on the frontend and in REST API responses as well. Therefore, don't
	 * use `is_admin()` to limit execution to the admin.
	 *
	 * The actual settings submenu/page is only created during the `admin_menu`
	 * action. This is handled internally, so you can call this function earlier
	 * without problems.
	 *
	 * @param string $slug The settings page slug.
	 * @param array  $args The settings page arguments keyed by: menu_type, menu_title, page_title, page_description,
	 *                     parent_slug, form_action, capability, load_page_callback, show_page_callback, icon_url, position,
	 *                     plugin_basename. The menu and page titles default to the slug.
	 *
	 * @return static|null A new or existing settings page instance matching the slug,
	 * or null if the slug is empty.
	 */
	public static function register_page( string $slug, array $args ): static|null {
		if ( empty( $slug ) ) {
			return null;
		}

		if ( ! array_key_exists( $slug, static::$instances ) ) {
			static::$instances[ $slug ] = new static( $slug, $args );
		}

		return static::$instances[ $slug ];
	}

	/**
	 * Constructor.
	 *
	 * @param string $slug The settings page slug.
	 * @param array  $args The settings page arguments keyed by: menu_type, menu_title, page_title, page_description,
	 *                     parent_slug, form_action, capability, load_page_callback, show_page_callback, icon_url, position,
	 *                     plugin_basename. The menu and page titles default to the slug.
	 */
	protected function __construct( string $slug, array $args ) {
		$this->slug  = $slug;
		$parent_slug = $args['parent_slug'] ?? '';
		$icon_url    = $args['icon_url'] ?? '';

		// Determine the menu type if not explicitly set.
		$menu_type = $args['menu_type'] ?? match ( true ) {
			$parent_slug === $this->slug => 'top-menu',
			boolval( $icon_url ) => 'top-menu',
			default => 'sub-menu',
		};

		$this->args = wp_parse_args( $args, [
			'menu_type'          => $menu_type, // Options: 'top-menu' | 'sub-menu'.
			'menu_title'         => $this->slug,
			'page_title'         => $this->slug,
			'page_description'   => '',
			'parent_slug'        => 'top-menu' === $menu_type ? $this->slug : 'options-general.php',
			'form_action'        => 'options.php',
			'capability'         => 'manage_options',
			'load_page_callback' => null,
			'show_page_callback' => [ $this, 'show_page' ],
			'icon_url'           => $icon_url,
			'position'           => null,
			'plugin_basename'    => '',
		] );

		// Adds the page to the admin menu.
		add_action( 'admin_menu', [ $this, 'add_menu' ] );

		// Core requires manage_options to save any settings group, unless the group's capability is filtered.
		add_filter( "option_page_capability_{$this->slug}", [ $this, 'get_capability' ] );

		// Displays a "Settings" link on the Plugins page.
		if ( $this->args['plugin_basename'] ) {
			$name = $this->args['plugin_basename'];
			add_filter( "plugin_action_links_{$name}", [ $this, 'plugin_action_links' ] );
		}
	}

	/**
	 * Gets the settings page instance matching the given slug.
	 *
	 * @param string $slug The settings page slug.
	 *
	 * @return static|null The settings page instance matching the given slug,
	 * or null if not found.
	 */
	public static function get_page( string $slug ): static|null {
		return static::$instances[ $slug ] ?? null;
	}

	/**
	 * Checks if a settings page with the given slug has been registered.
	 *
	 * @param string $slug The settings page slug.
	 */
	public static function has_page( string $slug ): bool {
		return (bool) static::get_page( $slug );
	}

	/**
	 * Adds the settings page to the admin menu, with a top-level item of its own for a `top-menu`.
	 */
	public function add_menu(): void {
		// Create a top-level menu page.
		if ( 'top-menu' === $this->args['menu_type'] ) {
			add_menu_page(
				$this->args['page_title'],
				$this->args['menu_title'],
				$this->args['capability'],
				$this->slug,
				null,
				$this->args['icon_url'],
			);
		}

		// Create the submenu page.
		$page = add_submenu_page(
			$this->args['parent_slug'],
			$this->args['page_title'],
			$this->args['menu_title'],
			$this->args['capability'],
			$this->slug,
			$this->args['show_page_callback'],
			$this->args['position'],
		);

		$hook_name = "load-{$page}";
		$callback  = $this->args['load_page_callback'];

		// Enqueue custom assets before the page is loaded.
		if ( $callback ) {
			add_action( $hook_name, $callback );
		}
	}

	/**
	 * Gets the capability required to save the settings of this page, for core's options.php.
	 */
	public function get_capability(): string {
		return $this->args['capability'];
	}

	/**
	 * Displays a "Settings" link for this plugin on the Plugins page.
	 *
	 * @param array $actions An array of plugin action links.
	 *
	 * @return array The modified action links.
	 */
	public function plugin_action_links( array $actions ): array {
		array_unshift( $actions, sprintf( '<a href="%s">%s</a>',
			esc_url( menu_page_url( $this->slug, false ) ),
			esc_html__( 'Settings', 'peroks-meta-fields-columns' ),
		) );

		return $actions;
	}

	/**
	 * Displays the settings page with content.
	 */
	public function show_page(): void {
		if ( current_user_can( $this->args['capability'] ) ) {
			echo '<div class="wrap">';
			printf( '<h1 class="peroks-meta-fields-columns-settings-page__title">%s</h1>', esc_html( get_admin_page_title() ) );

			// Core prints the notices, e.g. "Settings saved", only on pages under Settings.
			if ( 'options-general.php' !== $this->args['parent_slug'] ) {
				settings_errors();
			}

			if ( $this->args['page_description'] ) {
				printf( '<p class="peroks-meta-fields-columns-settings-page__description description">%s</p>',
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses().
					Utils::kses_description( (string) $this->args['page_description'] )
				);
			}

			printf( '<form method="post" action="%s">', esc_url( $this->args['form_action'] ) );

			settings_fields( $this->slug );
			do_settings_sections( $this->slug );
			submit_button();

			echo '</form>';
			echo '</div>';
		}
	}
}
