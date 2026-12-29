<?php
/**
 * The sanitize and auth callbacks of meta defined on the meta definition screen.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The sanitize and auth callbacks of meta defined on the meta definition screen.
 *
 * A definition only holds data. The callbacks are picked here, never supplied by the definition.
 */
class Sanitizers {

	/**
	 * Gets the sanitize callback for a field type and a meta type.
	 *
	 * The callbacks follow the recommendations in DEVELOPERS.md, see "Recommended args per field type".
	 * Every callback takes the value as its only argument that matters, since core passes three more. The plugin's own
	 * methods are called in a closure, so that those arguments never reach one that gets another parameter later.
	 *
	 * @param string|null $field_type The field type, null for a column without a field.
	 * @param string      $type       The registered meta type.
	 *
	 * @return callable The sanitize callback.
	 */
	public static function get_sanitize_callback( string|null $field_type, string $type ): callable {
		return match ( $field_type ) {
			'color'            => fn( $value ) => Convert::to_color( $value ),
			'color-palette',
			'gradient-palette' => fn( $value ) => sanitize_html_class( $value ),
			'email'            => 'sanitize_email',
			'list'             => fn( $value ) => static::sanitize_items( Convert::to_list( $value, "\n" ) ),
			'media'            => 'string' === $type ? fn( $value ) => Convert::to_media( $value ) : 'absint',
			'multibox'         => fn( $value ) => static::sanitize_items( Convert::to_array( $value ) ),
			'password'         => fn( $value ) => wp_check_invalid_utf8( $value ),
			'post-picker',
			'post-selector'    => 'absint',
			'richtext'         => fn( $value ) => static::sanitize_richtext( $value ),
			'textarea'         => 'sanitize_textarea_field',
			'url'              => fn( $value ) => esc_url_raw( $value ),
			default            => static::get_type_callback( $type ),
		};
	}

	/**
	 * Sanitizes each item of a multibox or list, and drops the items left empty.
	 *
	 * @param array $items The items.
	 *
	 * @return array The sanitized items.
	 */
	protected static function sanitize_items( array $items ): array {
		return Convert::to_list( array_map( 'sanitize_text_field', $items ) );
	}

	/**
	 * Sanitizes rich text like core's post content: users with the unfiltered_html capability can save any HTML.
	 *
	 * @param mixed $value The rich text.
	 *
	 * @return string The sanitized rich text.
	 */
	protected static function sanitize_richtext( mixed $value ): string {
		return current_user_can( 'unfiltered_html' ) ? wp_check_invalid_utf8( $value ) : wp_kses_post( $value );
	}

	/**
	 * Gets the sanitize callback for a meta type.
	 *
	 * @param string $type The registered meta type.
	 *
	 * @return callable The sanitize callback.
	 */
	protected static function get_type_callback( string $type ): callable {
		return match ( $type ) {
			'integer', 'number' => fn( $value ) => Convert::to_type( $value, $type ),
			'boolean'           => 'rest_sanitize_boolean',
			'array'             => fn( $value ) => static::sanitize_items( Convert::to_array( $value ) ),
			default             => 'sanitize_text_field',
		};
	}

	/**
	 * Gets the auth callback for an object type: the user core asks about must be allowed to edit the object.
	 *
	 * @param string $object_type The object type: post, term or user.
	 *
	 * @return callable The auth callback.
	 */
	public static function get_auth_callback( string $object_type ): callable {
		$capability = "edit_{$object_type}";

		return fn( bool $allowed, string $meta_key, int $object_id, int $user_id ): bool =>
			$allowed && user_can( $user_id, $capability, $object_id );
	}
}
