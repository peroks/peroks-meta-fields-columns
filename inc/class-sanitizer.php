<?php
/**
 * Sanitizes the values of meta keys and settings with a field.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitizes the values of meta keys and settings with a field, by the schema of the field type.
 *
 * A key with a field and no sanitize callback of its own gets one when it is registered, which every write runs: the
 * forms, the REST API and code. An array or object in the REST API without a schema of its own also gets the field
 * type's. The forms validate and convert their values here before they store them.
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
	 * Sanitizes a value of a meta key or setting with a field.
	 *
	 * The value is converted like a form save, i.e. '0' to 0 for a number, then each string is sanitized by the format
	 * of the schema, also in the parts of an array or object the schema doesn't describe.
	 *
	 * @param mixed $value The value.
	 * @param array $args The meta or setting args.
	 *
	 * @return mixed The sanitized value.
	 */
	public static function sanitize( mixed $value, array $args ): mixed {
		// An empty value stays as written. Writing a value can't delete it.
		$value = static::get_storable_value( $value, $args ) ?? $value;
		return static::sanitize_value( $value, Schema::for_field( $args ) );
	}

	/**
	 * Checks if a submitted value passes the field's schema, the way core checks a value sent over REST.
	 *
	 * The value is checked in the schema's shape, i.e. a list's lines as an array. An empty value deletes, so it
	 * passes. Invalid UTF-8 doesn't pass, as the database would refuse it.
	 *
	 * @param mixed $value The submitted value.
	 * @param array $args The meta or setting args.
	 *
	 * @return bool True if the value can be stored.
	 */
	public static function is_valid_value( mixed $value, array $args ): bool {
		// Check the value for invalid UTF-8.
		if ( ! static::is_valid_utf8( $value ) ) {
			return false;
		}

		$schema = Schema::for_field( $args );

		if ( static::is_preserved_value( $value, $schema ) ) {
			// The parts of an array or object may be undescribed, but a single value can't hold an array.
			return in_array( $schema['type'], [ 'array', 'object' ], true );
		}

		$value = Convert::to_schema( $value, $schema, Utils::get_field_separator( $args ) );
		return is_null( $value ) || true === rest_validate_value_from_schema( $value, $schema );
	}

	/**
	 * Checks for a WP_Error at any depth. Core leaves one in the place of each part that it refuses.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True if the value is or holds a WP_Error.
	 */
	protected static function has_error( mixed $value ): bool {
		if ( is_array( $value ) ) {
			return (bool) array_filter( $value, [ static::class, 'has_error' ] );
		}
		return is_wp_error( $value );
	}

	/**
	 * Gets the value to store for a value.
	 *
	 * Used before writing, like a REST save of post meta: the value is converted to the schema's shape, i.e. a list's
	 * lines to an array, then to its type with core's rest_sanitize_value_from_schema(), which also sanitizes core's
	 * own formats, i.e. an email. It isn't validated here: the forms validate first, and the sanitize_callback runs
	 * last, when the value is stored. Before reading, i.e. for a control, Render converts the stored value instead.
	 *
	 * @param mixed $value The value.
	 * @param array $args The meta or setting args.
	 *
	 * @return mixed The value to store, or null for an empty value (deleted, so the default applies).
	 */
	public static function get_storable_value( mixed $value, array $args ): mixed {
		$schema = Schema::for_field( $args );

		// Converting would lose parts of a value that the schema doesn't describe.
		if ( static::is_preserved_value( $value, $schema ) ) {
			return $value;
		}

		// Converts a value to fit the schema. An empty value can become null.
		$value = Convert::to_schema( $value, $schema, Utils::get_field_separator( $args ) );

		if ( isset( $value ) ) {
			// Only a registered schema with anyOf, oneOf or uniqueItems can fail here, also in a part of the value.
			// The converted value is then used.
			$sanitized = rest_sanitize_value_from_schema( $value, $schema );
			return static::has_error( $sanitized ) ? $value : $sanitized;
		}
		return $value;
	}

	/**
	 * Checks if a string, or every string in an array, is valid UTF-8. Like core, only on a UTF-8 site.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool False if a string is invalid, true otherwise, also for other types.
	 */
	protected static function is_valid_utf8( mixed $value ): bool {
		// Only strings are checked. wp_check_invalid_utf8() would turn i.e. false into an empty string.
		$check = fn( mixed $item ): mixed => is_string( $item ) ? wp_check_invalid_utf8( $item ) : $item;
		return map_deep( $value, $check ) === $value;
	}

	/**
	 * Checks if a value is preserved as it is when converted, since the schema doesn't describe its parts.
	 *
	 * I.e. an object whose properties aren't described, which core would empty, or an array with named keys for a
	 * string, which would lose its keys. A list is still joined to a string. The properties of a map are described.
	 *
	 * @param mixed $value The value.
	 * @param array $schema The REST schema of the value.
	 *
	 * @return bool True if the value is preserved as it is.
	 */
	protected static function is_preserved_value( mixed $value, array $schema ): bool {
		$is_composite   = is_array( $value ) || is_object( $value );
		$has_properties = ! empty( $schema['properties'] )
			|| ! empty( $schema['patternProperties'] )
			|| ! empty( $schema['additionalProperties'] );

		return match ( $schema['type'] ) {
			'object'  => ! $has_properties && '' !== $value,
			'array'   => empty( $schema['items'] ) && $is_composite,
			'string'  => $is_composite && ! ( is_array( $value ) && array_is_list( $value ) ),
			'integer',
			'number',
			'boolean' => $is_composite,
			default   => false,
		};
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
	 * Core needs the items of an array, and the properties of an object, which other types have none of. Their rules
	 * would only make the block editor fail to save: a key that was never stored reads as null when an empty string
	 * breaks its schema, i.e. a date, and core refuses to save that null.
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

		// Only a schema that describes the parts of a value is added. An object's parts can also be a map.
		$schema    = Schema::for_field( $args );
		$has_parts = isset( $schema['items'] )
			|| isset( $schema['properties'] )
			|| isset( $schema['patternProperties'] )
			|| ! empty( $schema['additionalProperties'] );

		// Core refuses to register a key with a default that its schema doesn't accept. An object registers without the
		// schema instead. An array doesn't register without its items, so it keeps them, and core names the default.
		$is_refused = 'object' === $schema['type']
			&& array_key_exists( 'default', $args )
			&& true !== rest_validate_value_from_schema( $args['default'], $schema );

		if ( $has_parts && ! $is_refused ) {
			$rest_args            = is_array( $args['show_in_rest'] ) ? $args['show_in_rest'] : [];
			$args['show_in_rest'] = [ 'schema' => $schema ] + $rest_args;
		}
		return $args;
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
		// Converting doesn't sanitize a value that core rejects, i.e. with duplicate items, so core runs again here.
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
			'url'        => esc_url_raw( $value ),
			default      => sanitize_textarea_field( $value ),
		};
	}

	/**
	 * Gets the schema of a property like core: by its name, else by a pattern, else the schema of a map.
	 *
	 * @param string $name The property name.
	 * @param array  $schema The schema of the array or object.
	 *
	 * @return array The schema, empty for a property the schema doesn't describe.
	 */
	protected static function get_property_schema( string $name, array $schema ): array {
		// A map has one schema for its values. It's false for an object without extra properties.
		$map_schema = $schema['additionalProperties'] ?? [];
		$map_schema = is_array( $map_schema ) ? $map_schema : [];

		return $schema['properties'][ $name ]
			?? rest_find_matching_pattern_property_schema( $name, $schema )
			?? $map_schema;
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
			$item_schema     = $schema['items'] ?? static::get_property_schema( (string) $name, $schema );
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
			$property_schema = static::get_property_schema( (string) $name, $schema );
			$object->$name   = static::sanitize_value( $property, $property_schema );
		}
		return $object;
	}
}
