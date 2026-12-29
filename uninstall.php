<?php
/**
 * Deletes the plugin data when the plugin is deleted, if the settings say so.
 *
 * This runs without the plugin loaded, so the option names are written out here. They are the constants
 * `Definitions::OPTION` and `Settings::OPTION`. The options belong to one site each, so every site of a network is checked.
 *
 * @package peroks-meta-fields-columns
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$peroks_meta_fields_columns_clean = static function (): void {
	$settings = (array) get_option( 'peroks_meta_fields_columns_settings', [] );

	if ( ! empty( $settings['uninstall'] ) ) {
		delete_option( 'peroks_meta_fields_columns_definitions' );
		delete_option( 'peroks_meta_fields_columns_settings' );
	}
};

if ( is_multisite() ) {
	foreach ( get_sites( [
		'fields' => 'ids',
		'number' => 0,
	] ) as $peroks_meta_fields_columns_site ) {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.switch_to_blog_switch_to_blog -- Only options are deleted.
		switch_to_blog( $peroks_meta_fields_columns_site );
		$peroks_meta_fields_columns_clean();
		restore_current_blog();
	}
} else {
	$peroks_meta_fields_columns_clean();
}
