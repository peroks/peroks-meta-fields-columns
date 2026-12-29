<?php
/**
 * The general settings of the plugin.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The general settings of the plugin.
 *
 * They are stored in one option that is only read by the meta definition screen, so it isn't autoloaded.
 */
class Settings {
	use Singleton;

	/**
	 * The option holding the settings.
	 *
	 * Also named in `uninstall.php`, which runs without this plugin loaded.
	 *
	 * @var string The option name.
	 */
	const OPTION = 'peroks_meta_fields_columns_settings';

	/**
	 * Gets the default settings.
	 *
	 * - `uninstall`: Whether the definitions and settings are deleted when the plugin is deleted.
	 *
	 * @return array The default settings.
	 */
	public static function get_defaults(): array {
		return [ 'uninstall' => false ];
	}

	/**
	 * Gets the settings, with the defaults for those that are not stored.
	 *
	 * @return array The settings.
	 */
	public function get(): array {
		return array_replace( static::get_defaults(), (array) get_option( static::OPTION, [] ) );
	}

	/**
	 * Updates the settings. A setting that is left out keeps its value.
	 *
	 * @param array $input The new settings.
	 *
	 * @return array The settings.
	 */
	public function update( array $input ): array {
		$input    = array_replace( $this->get(), $input );
		$settings = [ 'uninstall' => rest_sanitize_boolean( $input['uninstall'] ) ];

		update_option( static::OPTION, $settings, false );
		return $settings;
	}
}
