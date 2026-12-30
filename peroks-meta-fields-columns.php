<?php
/**
 * Plugin Name:       Peroks Meta Fields and Columns
 * Description:       Display admin fields and table columns for post, term and user meta, both new and existing.
 * Plugin URI:        https://github.com/peroks/peroks-meta-fields-columns
 * Version:           2.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.2
 * Author:            Peroks
 * Author URI:        https://github.com/peroks
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       peroks-meta-fields-columns
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

// Guard against declaring the class twice.
if ( class_exists( Plugin::class, false ) ) {
	return;
}

// Require the singleton trait.
require_once __DIR__ . '/inc/trait-singleton.php';

/**
 * The plugin main class.
 */
class Plugin {
	use Singleton;

	/**
	 * The full path to this file.
	 *
	 * @var string The plugin file.
	 */
	const FILE = __FILE__;

	/**
	 * The plugin prefix. Use lowercase and underscores as word separator.
	 *
	 * @var string The plugin prefix (underscore).
	 */
	const PREFIX = 'peroks_meta_fields_columns';

	/**
	 * Constructor.
	 */
	protected function __construct() {
		$this->autoload();
		$this->run();
	}

	/**
	 * Registers autoloading.
	 */
	protected function autoload(): void {
		$classes = [
			// Plugin setup.
			__NAMESPACE__ . '\\Setup'          => static::path( 'inc/class-setup.php' ),

			// Helpers and utilities.
			__NAMESPACE__ . '\\Utils'          => static::path( 'inc/class-utils.php' ),
			__NAMESPACE__ . '\\Convert'        => static::path( 'inc/class-convert.php' ),
			__NAMESPACE__ . '\\Schema'         => static::path( 'inc/class-schema.php' ),
			__NAMESPACE__ . '\\Sanitizer'      => static::path( 'inc/class-sanitizer.php' ),

			// Rendering built-in fields.
			__NAMESPACE__ . '\\Render'         => static::path( 'inc/class-render.php' ),

			// Abstract base classes for fields and sections.
			__NAMESPACE__ . '\\Base_Fields'    => static::path( 'inc/class-base-fields.php' ),
			__NAMESPACE__ . '\\Base_Sections'  => static::path( 'inc/class-base-sections.php' ),

			// Helper class for creating simple setting pages.
			__NAMESPACE__ . '\\Setting_Pages'  => static::path( 'inc/class-setting-pages.php' ),

			// Setting, user, post and term fields.
			__NAMESPACE__ . '\\Setting_Fields' => static::path( 'inc/class-setting-fields.php' ),
			__NAMESPACE__ . '\\User_Fields'    => static::path( 'inc/class-user-fields.php' ),
			__NAMESPACE__ . '\\Post_Fields'    => static::path( 'inc/class-post-fields.php' ),
			__NAMESPACE__ . '\\Term_Fields'    => static::path( 'inc/class-term-fields.php' ),

			// The definitions, their schemas and the registration of meta.
			__NAMESPACE__ . '\\Catalog'        => static::path( 'inc/admin/class-catalog.php' ),
			__NAMESPACE__ . '\\Definitions'    => static::path( 'inc/admin/class-definitions.php' ),
			__NAMESPACE__ . '\\Field_Types'    => static::path( 'inc/admin/class-field-types.php' ),
			__NAMESPACE__ . '\\Validator'      => static::path( 'inc/admin/class-validator.php' ),
			__NAMESPACE__ . '\\Registry'       => static::path( 'inc/admin/class-registry.php' ),

			// The abilities used by the meta definition screen and the settings they read and write.
			__NAMESPACE__ . '\\Abilities'      => static::path( 'inc/admin/class-abilities.php' ),
			__NAMESPACE__ . '\\Settings'       => static::path( 'inc/admin/class-settings.php' ),

			// The meta definition screen.
			__NAMESPACE__ . '\\Admin'          => static::path( 'inc/admin/class-admin.php' ),
		];

		spl_autoload_register( function ( $name ) use ( $classes ) {
			if ( array_key_exists( $name, $classes ) ) {
				require $classes[ $name ];
			}
		} );
	}

	/**
	 * Loads and runs the plugin classes.
	 * You must register your classes for autoloading (above) before you can run them here.
	 */
	protected function run(): void {
		Setup::instance();
		Sanitizer::instance();
		Registry::instance();
		Abilities::instance();

		// Initialize fields and columns.
		if ( is_admin() ) {
			Setting_Fields::instance();
			User_Fields::instance();
			Post_Fields::instance();
			Term_Fields::instance();
			Admin::instance();
		}
	}

	/**
	 * Gets the plugin version from the plugin header.
	 *
	 * @return string The plugin version.
	 */
	public static function version(): string {
		static $version;

		$version ??= get_file_data( static::FILE, [ 'version' => 'Version' ] )['version'];
		return $version;
	}

	/**
	 * Gets a full filesystem path from a local path.
	 *
	 * @param string $path The local path relative to this plugin's root directory.
	 *
	 * @return string The full filesystem path.
	 */
	public static function path( string $path = '' ): string {
		$path = ltrim( trim( $path ), '/' );
		return plugin_dir_path( self::FILE ) . $path;
	}

	/**
	 * Gets the URL to the given local path.
	 *
	 * @param string $path The local path relative to this plugin's root directory.
	 *
	 * @return string The URL.
	 */
	public static function url( string $path = '' ): string {
		$path = ltrim( trim( $path ), '/' );
		return plugins_url( $path, self::FILE );
	}
}

// Initialize the plugin and notify that it's fully loaded and ready.
add_action( 'plugins_loaded', function () {
	do_action( 'peroks_meta_fields_columns_loaded', Plugin::instance() );
}, 15 );
