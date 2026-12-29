<?php
/**
 * The meta definition screen: the menu page and its assets.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The meta definition screen: the menu page and its assets.
 *
 * The screen is one React app, mounted on the page. It routes between its list and form views with the `view` query
 * arg, see `src/admin`.
 */
class Admin {
	use Singleton;

	/**
	 * The slug of the admin page.
	 *
	 * @var string The page slug.
	 */
	const PAGE = 'peroks-meta-fields-columns';

	/**
	 * The hook suffix of the admin page.
	 *
	 * @var string
	 */
	protected string $hook = '';

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// Adds the page under Settings.
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );

		// Loads the app on its own page only.
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// Links to the page from the plugin's row on the Plugins screen.
		add_filter( 'plugin_action_links_' . plugin_basename( Plugin::FILE ), [ $this, 'plugin_action_links' ] );
	}

	/**
	 * Adds the admin page under Settings.
	 *
	 * This is a public hook callback.
	 */
	public function add_menu_page(): void {
		$title = __( 'Peroks Meta Fields and Columns', 'peroks-meta-fields-columns' );
		$hook  = add_options_page( $title, $title, Definitions::get_capability(), static::PAGE, [ $this, 'render_page' ] );

		$this->hook = (string) $hook;
	}

	/**
	 * Prints the element the app is mounted on.
	 *
	 * This is a public hook callback.
	 */
	public function render_page(): void {
		echo '<div class="wrap"><div id="peroks-meta-fields-columns-admin"></div></div>';
	}

	/**
	 * Enqueues the app on the admin page.
	 *
	 * This is a public hook callback.
	 *
	 * @param string $hook The hook suffix of the current admin page.
	 */
	public function enqueue_assets( string $hook ): void {
		$asset_path = Plugin::path( 'build/admin/index.asset.php' );

		if ( $hook === $this->hook && file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-admin';
			$style_url  = Plugin::url( 'build/admin/style-index.css' );
			$script_url = Plugin::url( 'build/admin/index.js' );
			$asset      = require $asset_path;

			wp_enqueue_style( $handle, $style_url, [ 'wp-components' ], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $asset['dependencies'], $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Adds a "Settings" link to the plugin's row on the Plugins screen, for users who can manage the definitions.
	 *
	 * This is a public hook callback.
	 *
	 * @param string[] $actions The action links of the plugin.
	 *
	 * @return string[] The action links.
	 */
	public function plugin_action_links( array $actions ): array {
		if ( current_user_can( Definitions::get_capability() ) ) {
			array_unshift( $actions, sprintf( '<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . static::PAGE ) ),
				esc_html__( 'Settings', 'peroks-meta-fields-columns' ),
			) );
		}

		return $actions;
	}
}
