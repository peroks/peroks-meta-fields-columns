<?php
/**
 * Sanitizes the values of meta keys and settings with a field.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitizes the values of meta keys and settings with a field, by the schema of the field type.
 *
 * A key with a field and no sanitize callback of its own gets one when it is registered. It runs on every write, from
 * the forms, the REST API and code. An array or object in the REST API without a schema of its own also gets the field
 * type's. The forms convert, validate and sanitize a submitted value here before they store it.
 */
class Sanitizer {
	use Singleton;

	/**
	 * The formats left to core, which sanitizes them in rest_sanitize_value_from_schema().
	 */
	const CORE_FORMATS = [ 'date-time', 'hex-color', 'ip', 'text-field', 'textarea-field', 'uri', 'uuid' ];

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// Adds the sanitize callback and REST schema to a meta key, after the other filters have changed the args.
		add_filter( 'register_meta_args', [ $this, 'filter_meta_args' ], PHP_INT_MAX, 4 );

		// The same for a setting.
		add_filter( 'register_setting_args', [ $this, 'filter_setting_args' ], PHP_INT_MAX, 4 );
	}

	/**
	 * Adds the sanitize callback and the REST schema to the args of a meta key with a field.
	 *
	 * This is a public hook callback.
	 *
	 * @param array  $args        The meta args.
	 * @param array  $defaults    The default meta args.
	 * @param string $object_type The object type.
	 * @param string $meta_key    The meta key.
	 *
	 * @return array The meta args.
	 */
	public function filter_meta_args( array $args, array $defaults, string $object_type, string $meta_key ): array {
		if ( Utils::has_field( $args ) ) {
			// The filter that core adds the sanitize callback to.
			$hook    = "sanitize_{$object_type}_meta_{$meta_key}";
			$subtype = $args['object_subtype'] ?? '';

			if ( $subtype ) {
				$hook .= "_for_{$subtype}";
			}

			return static::add_args( $args, $hook );
		}
		return $args;
	}

	/**
	 * Adds the sanitize callback and the REST schema to the args of a setting with a field.
	 *
	 * This is a public hook callback.
	 *
	 * @param array  $args         The setting args.
	 * @param array  $defaults     The default setting args.
	 * @param string $option_group The settings group.
	 * @param string $option_name  The option name.
	 *
	 * @return array The setting args.
	 */
	public function filter_setting_args( array $args, array $defaults, string $option_group, string $option_name ): array {
		if ( Utils::has_field( $args ) ) {
			return static::add_args( $args, "sanitize_option_{$option_name}" );
		}
		return $args;
	}

	/**
	 * Adds the sanitize callback and the REST schema to the args of a key with a field.
	 *
	 * A sanitize callback in the args or already on the filter stays the only one. The one on the filter is the
	 * developer's, or the plugin's from an earlier registration of the key.
	 *
	 * @param array  $args The meta or setting args.
	 * @param string $hook The sanitize filter of the key.
	 *
	 * @return array The args.
	 */
	protected static function add_args( array $args, string $hook ): array {
		// An existing sanitizer is preserved.
		if ( empty( $args['sanitize_callback'] ) && ! has_filter( $hook ) ) {
			$args['sanitize_callback'] = fn( mixed $value ): mixed => static::sanitize( $value, $args );
		}

		return static::add_rest_schema( $args );
	}

	/**
	 * Adds the field type's schema to the registration of an array or object in the REST API.
	 *
	 * Core needs the items of an array and the properties of an object. The schema of any other type would only make the
	 * block editor fail to save: a key that was never stored reads as null when an empty string breaks its schema, i.e. a
	 * date, and core refuses to save that null.
	 *
	 * @link https://core.trac.wordpress.org/ticket/66377
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return array The meta or setting args.
	 */
	protected static function add_rest_schema( array $args ): array {
		// A schema array is truthy, so adding one to a key that isn't in the REST API would expose it there.
		// An existing schema is preserved.
		if ( empty( $args['show_in_rest'] ) || isset( $args['show_in_rest']['schema'] ) ) {
			return $args;
		}

		// Core refuses array meta without a schema, so an array always gets one. An object gets none when the schema refuses
		// its default, as core would then refuse the meta key.
		$schema    = Schema::for_field( $args );
		$is_valid  = rest_validate_value_from_schema( $args['default'] ?? null, $schema );
		$is_needed = match ( $schema['type'] ) {
			'array'  => true,
			'object' => true === $is_valid || ! array_key_exists( 'default', $args ),
			default  => false,
		};

		if ( $is_needed ) {
			$rest_args            = is_array( $args['show_in_rest'] ) ? $args['show_in_rest'] : [];
			$args['show_in_rest'] = [ 'schema' => $schema ] + $rest_args;
		}
		return $args;
	}

	/**
	 * Converts, validates and sanitizes a submitted form value before it's stored.
	 *
	 * The block editor and the REST API do the same: the editor converts the value, then core validates and sanitizes it
	 * by its schema. The sanitize_callback runs after this, when the value is stored.
	 *
	 * @param mixed $value The submitted value, unslashed.
	 * @param array $args The meta or setting args.
	 *
	 * @return mixed The value to store, null if it's empty (the default applies), or a WP_Error if it's invalid.
	 */
	public static function prepare( mixed $value, array $args ): mixed {
		// The database would refuse invalid UTF-8.
		if ( ! Utils::is_valid_utf8( $value ) ) {
			return new WP_Error( 'invalid_utf8' );
		}

		// Converts the submitted form value to the type and format that the field requires.
		$schema    = Schema::for_field( $args );
		$converted = Convert::to_schema( $value, $schema, Utils::get_field_separator( $args ) );

		// An empty value that doesn't match the schema is converted to null.
		if ( is_null( $converted ) ) {
			return null;
		}

		// Validates and sanitizes like the REST API. The sanitize_callback sanitizes the plugin's own formats later.
		$is_valid = rest_validate_value_from_schema( $converted, $schema );
		return is_wp_error( $is_valid ) ? $is_valid : static::sanitize_from_schema( $converted, $schema );
	}

	/**
	 * Converts and sanitizes the value of a meta key or setting.
	 *
	 * This is the sanitize_callback, so it runs on every write. It never refuses a value, as WordPress stores what it
	 * returns. The forms and the REST API validate before the write.
	 *
	 * @param mixed $value The value.
	 * @param array $args The meta or setting args.
	 *
	 * @return mixed The sanitized value.
	 */
	public static function sanitize( mixed $value, array $args ): mixed {
		$schema    = Schema::for_field( $args );
		$converted = Convert::to_schema( $value, $schema, Utils::get_field_separator( $args ) );

		// An empty value that doesn't match the schema is converted to null. The original value is kept instead.
		if ( is_null( $converted ) ) {
			return $value;
		}

		// Core ignores the plugin's own formats, so they are sanitized after it.
		$sanitized = static::sanitize_from_schema( $converted, $schema );
		return static::sanitize_value( $sanitized, $schema );
	}

	/**
	 * Sanitizes a converted value with core's schema function: sets its type and sanitizes core's own formats.
	 *
	 * @param mixed $value The converted value.
	 * @param array $schema The schema of the value.
	 *
	 * @return mixed The sanitized value, or the converted value when it doesn't fit the schema or core refuses it.
	 */
	protected static function sanitize_from_schema( mixed $value, array $schema ): mixed {
		// Mostly for a value written by code: the forms and the REST API validate first.
		if ( ! static::fits_schema( $value, $schema ) ) {
			return $value;
		}

		// Core can refuse even a valid value, i.e. [ '1', '01' ] has unique items until they are integers.
		$sanitized = rest_sanitize_value_from_schema( $value, $schema );
		return is_null( $sanitized ) || Utils::has_error( $sanitized ) ? $value : $sanitized;
	}

	/**
	 * Sanitizes the strings of a value, walking arrays and objects.
	 *
	 * @param mixed $value The value.
	 * @param array $schema The schema of the value, empty for a part the schema doesn't describe.
	 *
	 * @return mixed The sanitized value.
	 */
	protected static function sanitize_value( mixed $value, array $schema ): mixed {
		$schema = Schema::get_matching( $value, $schema );

		return match ( true ) {
			is_string( $value ) => static::sanitize_string( $value, $schema['format'] ?? '' ),
			is_array( $value )  => static::sanitize_array( $value, $schema ),
			is_object( $value ) => static::sanitize_object( $value, $schema ),
			default             => $value,
		};
	}

	/**
	 * Sanitizes a string by the format of its schema.
	 *
	 * @param string $value The string.
	 * @param string $format The format, an empty string for none.
	 *
	 * @return string The sanitized string.
	 */
	protected static function sanitize_string( string $value, string $format ): string {
		// Needed when sanitize_from_schema() kept the converted value, i.e. a list with duplicate items.
		if ( in_array( $format, static::CORE_FORMATS, true ) ) {
			return rest_sanitize_value_from_schema( $value, [
				'type'   => 'string',
				'format' => $format,
			] );
		}

		// Like core's post content: users with the unfiltered_html capability can save any HTML.
		if ( 'richtext' === $format && current_user_can( 'unfiltered_html' ) ) {
			return wp_check_invalid_utf8( $value );
		}

		return match ( $format ) {
			'color'      => Convert::to_color( $value ),
			'date'       => sanitize_text_field( $value ),
			'email'      => sanitize_email( $value ),
			'html-class' => sanitize_html_class( $value ),
			'media'      => Convert::to_media( $value ),
			'password'   => trim( wp_check_invalid_utf8( $value ) ),
			'richtext'   => wp_kses_post( $value ),
			'text'       => sanitize_text_field( $value ),
			'time'       => sanitize_text_field( $value ),
			'url'        => sanitize_url( $value ),
			default      => sanitize_textarea_field( $value ),
		};
	}

	/**
	 * Sanitizes the items of an array. A list drops the items left empty.
	 *
	 * @param array $values The array.
	 * @param array $schema The schema of the array or object.
	 *
	 * @return array The sanitized array.
	 */
	protected static function sanitize_array( array $values, array $schema ): array {
		foreach ( $values as $name => $item ) {
			$item_schema     = $schema['items'] ?? Schema::get_property( (string) $name, $schema );
			$values[ $name ] = static::sanitize_value( $item, $item_schema );
		}

		if ( isset( $schema['items'] ) && array_is_list( $values ) ) {
			$is_item = fn( mixed $item ): bool => '' !== $item && ! is_null( $item );
			return array_values( array_filter( $values, $is_item ) );
		}
		return $values;
	}

	/**
	 * Sanitizes the properties of an object.
	 *
	 * @param object $value The object.
	 * @param array  $schema The schema of the object.
	 *
	 * @return object A sanitized copy of the object.
	 */
	protected static function sanitize_object( object $value, array $schema ): object {
		// A copy, so the caller's object isn't changed.
		$object = clone $value;

		foreach ( get_object_vars( $object ) as $name => $property ) {
			$property_schema = Schema::get_property( (string) $name, $schema );
			$object->$name   = static::sanitize_value( $property, $property_schema );
		}
		return $object;
	}

	/**
	 * Checks if every array and object in a value is where its schema has one, at any depth.
	 *
	 * Core expects a validated value. It would turn an array into "Array" for a string and 1 for a number, fail on an
	 * object for a string, and empty an object without described properties.
	 *
	 * An undeclared property next to described ones still fits, and core removes it. If it was kept, the REST API would
	 * return null for the whole object.
	 *
	 * @param mixed $value The converted value.
	 * @param array $schema The schema of the value, empty for a part the schema doesn't describe.
	 *
	 * @return bool True if every array and object is where the schema has one, and its parts are described.
	 */
	protected static function fits_schema( mixed $value, array $schema ): bool {
		$is_composite   = is_array( $value ) || is_object( $value );
		$has_properties = ! empty( $schema['properties'] )
			|| ! empty( $schema['patternProperties'] )
			|| ! empty( $schema['additionalProperties'] );

		$fits = match ( $schema['type'] ?? '' ) {
			'string',
			'integer',
			'number',
			'boolean' => ! $is_composite,
			'array'   => ! $is_composite || ( is_array( $value ) && ! empty( $schema['items'] ) ),
			'object'  => is_null( $value ) || ( $has_properties && rest_is_object( $value ) ),
			default   => true,
		};

		if ( ! $fits || ! $is_composite ) {
			return $fits;
		}

		foreach ( (array) $value as $name => $item ) {
			$item_schema = $schema['items'] ?? Schema::get_property( (string) $name, $schema );

			if ( ! static::fits_schema( $item, $item_schema ) ) {
				return false;
			}
		}
		return true;
	}
}
