<?php
/**
 * The REST schemas of field values.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The REST schemas of field values: what a field stores, per meta or setting type and field type.
 *
 * A field type's get_schema callback returns a schema fragment: what it adds to the type, in core's REST schema format.
 * The `format` of a string says how Sanitizer cleans it. `email` and `date-time` are core's formats. The others are the
 * plugin's own, which core ignores: `color`, `date`, `html-class`, `media`, `password`, `richtext`, `text`, `textarea`,
 * `time` and `url`.
 *
 * It also looks up the part of a schema that applies to a property or a value, like core does.
 */
class Schema {
	/**
	 * Gets a schema fragment that only applies to a value of the string type.
	 *
	 * @param array $args The meta or settings args.
	 * @param array $fragment The fragment for a string.
	 *
	 * @return array The fragment, empty for any other type than string.
	 */
	protected static function for_string( array $args, array $fragment ): array {
		$type = $args['type'] ?? 'string';
		return 'string' === $type ? $fragment : [];
	}

	/**
	 * Gets the value schema of a single line of text, i.e. of a text, tel, radio, dropdown, checkbox or toggle control.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_text( array $args ): array {
		return static::for_string( $args, [ 'format' => 'text' ] );
	}

	/**
	 * Gets the value schema of an email control: an email address.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_email( array $args ): array {
		return static::for_string( $args, [ 'format' => 'email' ] );
	}

	/**
	 * Gets the value schema of a URL control.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_url( array $args ): array {
		return static::for_string( $args, [ 'format' => 'url' ] );
	}

	/**
	 * Gets the value schema of a password control, kept as typed except for spaces at either end.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_password( array $args ): array {
		return static::for_string( $args, [ 'format' => 'password' ] );
	}

	/**
	 * Gets the value schema of a number control: within its min and max attributes.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than integer or number.
	 */
	protected static function for_number( array $args ): array {
		$attributes = $args['field']['attributes'] ?? [];
		$bounds     = [
			'minimum' => $attributes['min'] ?? null,
			'maximum' => $attributes['max'] ?? null,
		];

		$bounds = array_filter( $bounds, 'is_numeric' );
		$bounds = array_map( fn( int|float|string $bound ): int|float => $bound + 0, $bounds );

		return match ( $args['type'] ?? 'string' ) {
			'integer',
			'number' => $bounds,
			default  => [],
		};
	}

	/**
	 * Gets the value schema of a color control: a hex color with or without alpha, or empty.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_color( array $args ): array {
		return static::for_string( $args, [
			'format'  => 'color',
			'pattern' => '^(#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8}))?$',
		] );
	}

	/**
	 * Gets the value schema of a color or gradient palette control: a preset slug.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_palette( array $args ): array {
		return static::for_string( $args, [ 'format' => 'html-class' ] );
	}

	/**
	 * Gets the value schema of a datetime control: a date-time string, stored as Y-m-d\TH:i:s.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_datetime( array $args ): array {
		return static::for_string( $args, [ 'format' => 'date-time' ] );
	}

	/**
	 * Gets the value schema of a date control: a date, stored as Y-m-d like the date input.
	 *
	 * Core has no format for a date alone, so a pattern checks it. Like core's date-time, it doesn't check that the date
	 * exists.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_date( array $args ): array {
		return static::for_string( $args, [
			'format'  => 'date',
			'pattern' => '^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$',
		] );
	}

	/**
	 * Gets the value schema of a time control: a time of day, stored as H:i like the time input.
	 *
	 * Core has no time format, so a pattern checks it.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_time( array $args ): array {
		return static::for_string( $args, [
			'format'  => 'time',
			'pattern' => '^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$',
		] );
	}

	/**
	 * Gets the value schema of a multibox control: an array of option keys, or a string that joins them.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than array or string.
	 */
	protected static function for_multibox( array $args ): array {
		$items = [
			'type'   => 'string',
			'format' => 'text',
		];

		return match ( $args['type'] ?? 'string' ) {
			'array'  => [ 'items' => $items ],
			'string' => [ 'format' => 'text' ],
			default  => [],
		};
	}

	/**
	 * Gets the value schema of a post selector or post picker control: a post ID.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than integer.
	 */
	protected static function for_post( array $args ): array {
		return match ( $args['type'] ?? 'string' ) {
			'integer' => [ 'minimum' => 0 ],
			default   => [],
		};
	}

	/**
	 * Gets the value schema of a textarea control: text with line breaks.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_textarea( array $args ): array {
		return static::for_string( $args, [ 'format' => 'textarea' ] );
	}

	/**
	 * Gets the value schema of a rich text control: HTML.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than string.
	 */
	protected static function for_richtext( array $args ): array {
		return static::for_string( $args, [ 'format' => 'richtext' ] );
	}

	/**
	 * Gets the value schema of a list control: an array of strings, or a string with one per line.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than array or string.
	 */
	protected static function for_list( array $args ): array {
		$items = [
			'type'   => 'string',
			'format' => 'text',
		];

		return match ( $args['type'] ?? 'string' ) {
			'array'  => [ 'items' => $items ],
			'string' => [ 'format' => 'textarea' ],
			default  => [],
		};
	}

	/**
	 * Gets the value schema of a media control: an attachment ID, or for a string also a URL.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than integer or string.
	 */
	protected static function for_media( array $args ): array {
		return match ( $args['type'] ?? 'string' ) {
			'integer' => [ 'minimum' => 0 ],
			'string'  => [ 'format' => 'media' ],
			default   => [],
		};
	}

	/**
	 * Gets the value schema of a focal point control: an object with x and y, an [ x, y ] array or an "x,y" string.
	 *
	 * The properties are in that order, so an "x,y" string converts to the object.
	 *
	 * @param array $args The meta or settings args.
	 *
	 * @return array The schema, empty for any other type than object, array or string.
	 */
	protected static function for_focalpoint( array $args ): array {
		$fraction = [
			'type'    => 'number',
			'minimum' => 0,
			'maximum' => 1,
		];

		return match ( $args['type'] ?? 'string' ) {
			'object' => [
				'properties' => [
					'x' => $fraction,
					'y' => $fraction,
				],
			],
			'array'  => [ 'items' => $fraction ],
			'string' => [ 'format' => 'text' ],
			default  => [],
		};
	}

	/**
	 * Gets the REST schema of a field value from the meta or setting args.
	 *
	 * The registered show_in_rest schema, merged like REST does, so it wins, type included. Otherwise the field type's
	 * schema fragment, where the registered type always wins. Objects don't accept other properties, like in REST.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return array The REST schema, just the type when there's neither.
	 */
	public static function for_field( array $args ): array {
		$type       = $args['type'] ?? 'string';
		$registered = $args['show_in_rest']['schema'] ?? null;
		$fragment   = static::get_schema_fragment( $args );

		if ( is_array( $registered ) ) {
			// A registered schema without a format gets the field type's, so the value is still sanitized by it.
			$format = isset( $fragment['format'] ) ? [ 'format' => $fragment['format'] ] : [];
			$schema = array_merge( [ 'type' => $type ], $format, $registered );
		} else {
			$schema = array_merge( $fragment, [ 'type' => $type ] );
		}

		return rest_default_additional_properties_to_false( $schema );
	}

	/**
	 * Adds to a value schema, and its items and properties, whether it accepts an empty string.
	 *
	 * The editor turns an empty value the schema doesn't accept into null, like Convert::to_schema(). Core decides,
	 * so the editor doesn't have to copy core's rules (enum, pattern, format, minLength).
	 *
	 * @param array $schema The REST schema of the value.
	 *
	 * @return array The schema with acceptsEmpty, for the editor only.
	 */
	public static function add_accepts_empty( array $schema ): array {
		$schema['acceptsEmpty'] = true === rest_validate_value_from_schema( '', $schema );

		if ( is_array( $schema['items'] ?? null ) ) {
			$schema['items'] = static::add_accepts_empty( $schema['items'] );
		}

		if ( is_array( $schema['properties'] ?? null ) ) {
			$schema['properties'] = array_map( [ static::class, 'add_accepts_empty' ], $schema['properties'] );
		}
		return $schema;
	}

	/**
	 * Gets the schema of a property like core: by its name, else by a pattern, else the schema of a map.
	 *
	 * @param string $name The property name.
	 * @param array  $schema The schema of the array or object.
	 *
	 * @return array The schema, empty for a property the schema doesn't describe.
	 */
	public static function get_property( string $name, array $schema ): array {
		// A map has one schema for its values. It's false for an object without extra properties.
		$map_schema = $schema['additionalProperties'] ?? [];
		$map_schema = is_array( $map_schema ) ? $map_schema : [];

		return $schema['properties'][ $name ]
			?? rest_find_matching_pattern_property_schema( $name, $schema )
			?? $map_schema;
	}

	/**
	 * Adds the anyOf or oneOf schema that the value matches to its schema, so its format is used, like core does.
	 *
	 * @param mixed $value The value.
	 * @param array $schema The schema of the value.
	 *
	 * @return array The schema, unchanged without anyOf and oneOf, or when the value doesn't match.
	 */
	public static function get_matching( mixed $value, array $schema ): array {
		$match = match ( true ) {
			isset( $schema['anyOf'] ) => rest_find_any_matching_schema( $value, $schema, '' ),
			isset( $schema['oneOf'] ) => rest_find_one_matching_schema( $value, $schema, '' ),
			default                   => [],
		};
		return is_wp_error( $match ) ? $schema : array_replace_recursive( $schema, $match );
	}

	/**
	 * Gets the field type's schema fragment, from its get_schema callback.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return array The fragment, empty when the field type adds nothing for the registered type.
	 */
	protected static function get_schema_fragment( array $args ): array {
		$field_type = Utils::get_field_type( $args );
		$controls   = Render::get_field_controls();
		$callback   = $controls[ $field_type ]['get_schema'] ?? null;

		// The built-in callbacks are protected. This class can call them.
		return is_callable( $callback ) ? call_user_func( $callback, $args ) : [];
	}
}
