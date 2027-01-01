<?php
/**
 * Convert values to different types.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use DateTime;
use Stringable;

defined( 'ABSPATH' ) || exit;

/**
 * Convert values to different types.
 */
class Convert {
	/**
	 * The number of decimals of a focal point's x and y.
	 */
	const FOCALPOINT_PRECISION = 2;

	/**
	 * The HTML attributes that React spells differently, by their lowercase name, and `style`, see to_props().
	 */
	const REACT_PROPS = [
		'accesskey'       => 'accessKey',
		'autocapitalize'  => 'autoCapitalize',
		'autocomplete'    => 'autoComplete',
		'autofocus'       => 'autoFocus',
		'class'           => 'className',
		'contenteditable' => 'contentEditable',
		'enterkeyhint'    => 'enterKeyHint',
		'for'             => 'htmlFor',
		'inputmode'       => 'inputMode',
		'maxlength'       => 'maxLength',
		'minlength'       => 'minLength',
		'readonly'        => 'readOnly',
		'spellcheck'      => 'spellCheck',
		'style'           => 'style',
		'tabindex'        => 'tabIndex',
	];

	/**
	 * Converts a value to a string.
	 *
	 * Arrays and objects are joined using the given separator, nested ones too.
	 * Strings are returned without changes, other types are cast to string.
	 *
	 * @param mixed  $value The value to convert.
	 * @param string $separator The separator to use between array elements.
	 *
	 * @return string The converted string.
	 */
	public static function to_string( mixed $value, string $separator = ',' ): string {
		if ( $value instanceof Stringable ) {
			return (string) $value;
		}
		if ( is_array( $value ) ) {
			$callback = fn( mixed $item ): string => static::to_string( $item, $separator );
			return join( $separator, array_map( $callback, $value ) );
		}
		if ( is_object( $value ) ) {
			return static::to_string( get_object_vars( $value ), $separator );
		}
		return (string) $value;
	}

	/**
	 * Converts a value to an array.
	 *
	 * A string is split on the separator, then trimmed, filtered for empty
	 * entries, and deduplicated — entries are not returned as originally typed.
	 *
	 * @param mixed  $value A value to be converted to an array.
	 * @param string $separator A string separator.
	 *
	 * @return array The converted array.
	 */
	public static function to_array( mixed $value, string $separator = ',' ): array {
		if ( is_string( $value ) ) {
			$value = array_map( 'trim', explode( $separator, $value ) );
			return array_values( array_unique( array_filter( $value, static fn( string $v ) => '' !== $v ) ) );
		}
		return (array) $value;
	}

	/**
	 * Converts a value to an object.
	 *
	 * @param mixed  $value A value to be converted to an object.
	 * @param string $separator A string separator.
	 *
	 * @return object The converted object.
	 */
	public static function to_object( mixed $value, string $separator = ',' ): object {
		if ( is_object( $value ) ) {
			return $value;
		}
		return (object) static::to_array( $value, $separator );
	}

	/**
	 * Converts a value to the given meta or setting type.
	 *
	 * @param mixed  $value The value to convert.
	 * @param string $type The target type: string, boolean, integer, number, array, object.
	 * @param string $separator The separator to use for string to array/object conversions.
	 *
	 * @return mixed The converted value.
	 */
	public static function to_type( mixed $value, string $type, string $separator = ',' ): mixed {
		return match ( $type ) {
			'string'  => static::to_string( $value, $separator ),
			'boolean' => (bool) $value,
			'integer' => (int) $value,
			'number'  => (float) $value,
			'array'   => static::to_array( $value, $separator ),
			'object'  => static::to_object( $value, $separator ),
			default   => $value,
		};
	}

	/**
	 * Converts a value to the shape of a REST schema, the way a REST save of post meta expects it.
	 *
	 * Only the shape changes: an empty value the schema doesn't accept becomes null (deleted, so the default
	 * applies), a list string becomes an array and a list a string, a "lat,lng" string an object, and a date or
	 * datetime the stored format of a date or date-time schema, see to_stored_datetime(). Invalid content is kept as it
	 * is, and so is an array that would lose its keys or nested parts as a string.
	 *
	 * @param mixed  $value The submitted value.
	 * @param array  $schema The REST schema of the value.
	 * @param string $separator The separator between array items in a string.
	 *
	 * @return mixed The converted value, or null for an empty value.
	 */
	public static function to_schema( mixed $value, array $schema, string $separator = ',' ): mixed {
		// Of several types, like [ 'string', 'array' ], core picks the first that fits the value. Otherwise the first is used.
		$types = array_values( array_diff( (array) ( $schema['type'] ?? 'string' ), [ 'null' ] ) );
		$type  = rest_get_best_type_for_value( $value, $types ) ?: $types[0] ?? 'string';

		// A string schema gets a list or boolean joined first, which can leave it empty.
		if ( 'string' === $type && ( is_bool( $value ) || static::is_flat_list( $value ) ) ) {
			$value = static::to_string( $value, $separator );
		}

		if ( '' === $value ) {
			$accepted = 'string' === $type && true === rest_validate_value_from_schema( $value, $schema );
			return $accepted ? $value : null;
		}

		return match ( $type ) {
			'string'            => static::to_schema_string( $value, $schema ),
			'integer', 'number' => is_bool( $value ) ? (int) $value : $value,
			'array'             => static::to_schema_array( $value, $schema, $separator ),
			'object'            => static::to_schema_object( $value, $schema ),
			default             => $value,
		};
	}

	/**
	 * Checks if a value is a list without nested arrays or objects, which can be joined to a string without losing parts.
	 *
	 * Like in core's rest_is_array(), a list can have gaps in its keys, i.e. a form without the row name[1].
	 *
	 * @param mixed $value The value.
	 */
	protected static function is_flat_list( mixed $value ): bool {
		$is_nested = fn( mixed $item ): bool => is_array( $item ) || is_object( $item );
		return wp_is_numeric_array( $value ) && ! array_any( $value, $is_nested );
	}

	/**
	 * Converts a value to the shape of a string schema, see to_schema().
	 *
	 * @param mixed $value The value, not empty.
	 * @param array $schema The string schema.
	 */
	protected static function to_schema_string( mixed $value, array $schema ): mixed {
		return match ( $schema['format'] ?? '' ) {
			'date'      => static::to_stored_datetime( $value, 'Y-m-d' ),
			'date-time' => static::to_stored_datetime( $value, 'Y-m-d\TH:i:s' ),
			default     => $value,
		};
	}

	/**
	 * Converts a date or datetime to a stored format, for writing.
	 *
	 * Like core, a value is a local time in the site's timezone: a value with a timezone is converted to it, and a time
	 * it skips (daylight saving) moves forward. A value PHP can't parse as a date is returned unchanged, so validation
	 * decides. The editor's Convert.toStoredDatetime() does the same.
	 *
	 * @param mixed  $value The submitted value, not empty.
	 * @param string $format The stored format, a PHP date() format string.
	 *
	 * @return mixed The stored date or datetime, or the value unchanged.
	 */
	protected static function to_stored_datetime( mixed $value, string $format ): mixed {
		$parsed = is_string( $value ) ? date_parse( $value ) : false;

		// A date has a year, unlike a time of day or "now", and exists, unlike 2026-02-30.
		if ( $parsed && is_int( $parsed['year'] ) && empty( $parsed['warning_count'] ) ) {
			$date = date_create( $value, wp_timezone() );

			// Not with wp_date(), which plugins can filter to show dates in another calendar.
			return $date ? $date->setTimezone( wp_timezone() )->format( $format ) : $value;
		}
		return $value;
	}

	/**
	 * Converts a value to the shape of an array schema, see to_schema().
	 *
	 * A string is split with to_list(), each item is converted to the items schema.
	 *
	 * @param mixed  $value The value, not empty.
	 * @param array  $schema The array schema.
	 * @param string $separator The separator between the items in a string.
	 */
	protected static function to_schema_array( mixed $value, array $schema, string $separator ): mixed {
		$value = is_string( $value ) ? static::to_list( $value, $separator ) : $value;

		if ( is_array( $value ) && isset( $schema['items'] ) ) {
			$value = array_map( fn( mixed $item ) => static::to_schema( $item, $schema['items'], $separator ), $value );
		}
		return $value;
	}

	/**
	 * Converts a value to the shape of an object schema, see to_schema().
	 *
	 * A string is split on commas, and a list is paired with the schema's properties in their order with
	 * to_record(), i.e. a "lat,lng" string with lat and lng. Each property is converted to its schema. Without
	 * properties in the schema, the value is kept as it is.
	 *
	 * @param mixed $value The value, not empty.
	 * @param array $schema The object schema.
	 */
	protected static function to_schema_object( mixed $value, array $schema ): mixed {
		$properties = $schema['properties'] ?? [];

		if ( ! $properties ) {
			return $value;
		}

		// Empty parts are kept, so a "lat,,alt" doesn't move the altitude to the longitude.
		$value = is_string( $value ) ? array_map( 'trim', explode( ',', $value ) ) : $value;
		$value = is_array( $value ) && array_is_list( $value ) ? static::to_record( $value, array_keys( $properties ) ) : $value;

		if ( is_array( $value ) ) {
			foreach ( array_intersect_key( $properties, $value ) as $name => $property ) {
				$value[ $name ] = static::to_schema( $value[ $name ], $property );
			}
		}
		return $value;
	}

	/**
	 * Converts a string or array to a list, trimmed and without empty items.
	 *
	 * A string is split on the separator. Unlike to_array(), duplicates are kept, i.e. a pair "10,10", and an
	 * array's empty items are dropped too, i.e. the empty lines of a list typed in the block editor.
	 *
	 * @param string|array $value The string to split, or an array.
	 * @param string       $separator The separator between the items in a string.
	 *
	 * @return array The items.
	 */
	public static function to_list( string|array $value, string $separator = ',' ): array {
		$list = is_string( $value ) ? explode( $separator, $value ) : $value;
		$list = array_map( fn( mixed $item ) => is_string( $item ) ? trim( $item ) : $item, $list );

		return array_values( array_filter( $list, fn( mixed $item ) => '' !== $item && isset( $item ) ) );
	}

	/**
	 * Pairs a list with names in their order, i.e. [ 59.9, 10.7 ] with lat and lng.
	 *
	 * @param array    $values The values.
	 * @param string[] $names The names.
	 *
	 * @return array The named values, as many as there are both.
	 */
	protected static function to_record( array $values, array $names ): array {
		$count = min( count( $values ), count( $names ) );
		return array_combine( array_slice( $names, 0, $count ), array_slice( $values, 0, $count ) );
	}

	/**
	 * Converts CamelCase and snake_case to kebab-case (dash-case).
	 *
	 * It is intended to generate id and class attributes.
	 *
	 * @param string $value The value to convert.
	 */
	public static function to_kebab( string $value ): string {
		$result = str_replace( '_', '-', $value );
		$result = preg_replace( '/(?<=[a-z])([A-Z])/', '-$1', $result );
		return strtolower( $result );
	}

	/**
	 * Converts a list of class names to a string suitable for the HTML class attribute.
	 *
	 * Empty or whitespace-only class names are omitted.
	 *
	 * @param string ...$classes Class names.
	 *
	 * @return string The concatenated, unique class names.
	 */
	public static function to_classes( string ...$classes ): string {
		return join( ' ', array_unique( array_filter( array_map( 'trim', $classes ) ) ) );
	}

	/**
	 * Converts an associative array to a string of CSS styles.
	 *
	 * @param string[] $styles An associative array of CSS style properties (keys) and their values.
	 */
	public static function to_style( array $styles ): string {
		return join( ' ', array_map( function ( string $key, string $value ): string {
			return "{$key}: {$value};";
		}, array_keys( $styles ), $styles ) );
	}

	/**
	 * Converts an associative array to a string of HTML attributes.
	 *
	 * Boolean attributes are rendered as key only when true, and omitted when false.
	 * Empty keys, or values that are empty after escaping, are omitted.
	 * URL attributes (href, src, action) are escaped with esc_url(), since esc_attr() alone
	 * doesn't sanitize schemes/protocols; all other attributes are rendered as key="value" with
	 * the value escaped via esc_attr().
	 *
	 * @param array  $attributes Attributes.
	 * @param string $prefix Prefix to add before generated string if any attributes exist.
	 * @param string $postfix Postfix to add after generated string if any attributes exist.
	 */
	public static function to_attributes( array $attributes, string $prefix = '', string $postfix = '' ): string {
		$result = array_filter( array_map( function ( string $key, mixed $value ): string {
			if ( empty( $key ) ) {
				return '';
			}
			if ( is_bool( $value ) ) {
				return $value ? sanitize_key( $key ) : '';
			}
			if ( is_string( $value ) && in_array( $key, [ 'href', 'src', 'action' ], true ) ) {
				$value = esc_url( trim( $value ) );
				return '' !== $value ? sprintf( '%s="%s"', sanitize_key( $key ), $value ) : '';
			}
			if ( is_string( $value ) ) {
				$value = esc_attr( trim( $value ) );
				return '' !== $value ? sprintf( '%s="%s"', sanitize_key( $key ), $value ) : '';
			}
			return sprintf( '%s="%s"', sanitize_key( $key ), esc_attr( strval( $value ) ) );
		}, array_keys( $attributes ), $attributes ) );

		return $result ? $prefix . join( ' ', $result ) . $postfix : '';
	}

	/**
	 * Converts an associative array of HTML attributes to React props, the block editor's counterpart of to_attributes().
	 *
	 * The names React spells differently get their React name, whatever the case, i.e. `readonly` and `readOnly` both
	 * become `readOnly`, and `class` becomes `className`. A `style` string becomes an object, since React throws on a
	 * string. Other attributes, i.e. `data-*`, `aria-*` and `placeholder`, and all values are kept as they are.
	 *
	 * @param array $attributes The HTML attributes.
	 *
	 * @return array The React props.
	 */
	public static function to_props( array $attributes ): array {
		$props = [];

		foreach ( $attributes as $name => $value ) {
			$name = static::REACT_PROPS[ strtolower( (string) $name ) ] ?? (string) $name;

			if ( 'style' === $name && is_string( $value ) ) {
				$value = static::to_style_object( $value );
			}

			$props[ $name ] = $value;
		}

		return $props;
	}

	/**
	 * Converts a CSS property to React's spelling: `border-top` to `borderTop`, `-webkit-x` to `WebkitX`, `-ms-x` to `msX`.
	 *
	 * @param string $property The CSS property.
	 *
	 * @return string The property of a React style object, a custom property (`--gap`) as it is.
	 */
	protected static function to_style_property( string $property ): string {
		if ( str_starts_with( $property, '--' ) ) {
			return $property;
		}

		$property = strtolower( $property );
		$camel    = str_replace( '-', '', ucwords( $property, '-' ) );

		// A vendor prefix keeps its capital, except Microsoft's.
		return ( str_starts_with( $property, '-' ) && ! str_starts_with( $property, '-ms-' ) ) ? $camel : lcfirst( $camel );
	}

	/**
	 * Converts a CSS declaration string to a React style object.
	 *
	 * The declarations are split at `;`, so a `;` inside a value, i.e. in a data URL, isn't supported. The properties are
	 * camelCase like React's, custom properties (`--gap`) are kept as they are.
	 *
	 * @param string $style The CSS declarations, i.e. `color: #c00; --gap: 1rem`.
	 *
	 * @return array<string, string> The style object, empty without declarations.
	 */
	protected static function to_style_object( string $style ): array {
		$result = [];

		foreach ( explode( ';', $style ) as $declaration ) {
			[ $property, $value ] = array_pad( explode( ':', $declaration, 2 ), 2, '' );
			$property             = trim( $property );

			if ( $property && '' !== trim( $value ) ) {
				$result[ static::to_style_property( $property ) ] = trim( $value );
			}
		}

		return $result;
	}

	/**
	 * Converts a value to a datetime-local input string (Y-m-d\TH:i).
	 *
	 * Returns the original value unchanged when it is empty, cannot be parsed or is a date that doesn't exist,
	 * i.e. 2026-02-30.
	 *
	 * @param mixed $value The stored date/time value to convert.
	 *
	 * @return mixed The formatted datetime string, or the original value if it cannot be parsed.
	 */
	public static function to_datetime( mixed $value ): mixed {
		return static::parse_date( $value, 'Y-m-d\TH:i' );
	}

	/**
	 * Converts a value to a date input string (Y-m-d).
	 *
	 * Returns the original value unchanged when it is empty, cannot be parsed or is a date that doesn't exist,
	 * i.e. 2026-02-30.
	 *
	 * @param mixed $value The stored date/time value to convert.
	 *
	 * @return mixed The formatted date string, or the original value if it cannot be parsed.
	 */
	public static function to_date( mixed $value ): mixed {
		return static::parse_date( $value, 'Y-m-d' );
	}

	/**
	 * Converts a value to a time input string (H:i), also the stored time format.
	 *
	 * Returns the original value unchanged when it is empty, cannot be parsed or is a date that doesn't exist,
	 * i.e. 2026-02-30.
	 *
	 * @param mixed $value The stored date/time value to convert.
	 *
	 * @return mixed The formatted time string, or the original value if it cannot be parsed.
	 */
	public static function to_time( mixed $value ): mixed {
		return static::parse_date( $value, 'H:i' );
	}

	/**
	 * Converts a value to a Unix timestamp (integer).
	 *
	 * Accepts any format recognised by date_create() — ISO 8601, MySQL datetime,
	 * Unix timestamps (int or numeric string), etc. Date-only values use midnight;
	 * time-only values (e.g. "12:00") are relative to today's date.
	 * Returns the original value unchanged when it is empty, cannot be parsed or is a date that doesn't exist,
	 * i.e. 2026-02-30.
	 *
	 * @param mixed $value The stored date/time value to convert.
	 *
	 * @return int|mixed The Unix timestamp, or the original value if it cannot be parsed.
	 */
	public static function to_timestamp( mixed $value ): mixed {
		if ( is_numeric( $value ) ) {
			return (int) $value;
		}

		$str = static::to_string( $value );

		// PHP only warns about a date that doesn't exist, and rolls it over, i.e. 2026-02-30 to 2 March.
		if ( empty( $str ) || date_parse( $str )['warning_count'] ) {
			return $value;
		}

		$dt = date_create( $str, wp_timezone() );
		return $dt ? $dt->getTimestamp() : $value;
	}

	/**
	 * Converts a focal point to a normalized value of the given post meta type.
	 *
	 * Accepts a focal point in any of the formats below and returns it in the format
	 * of the given type. x and y are fractions of the media width and height, clamped
	 * to [0, 1] and rounded to FOCALPOINT_PRECISION decimals.
	 *
	 * - 'string' (default): an "x,y" string, i.e. "0.5,0.25".
	 * - 'object': an array with x and y keys, like core's focal point picker value.
	 * - 'array': a list with x and y, i.e. [ 0.5, 0.25 ].
	 * - 'css': a CSS position string, i.e. "50% 25%", like core's background position.
	 *
	 * Any other type falls back to 'string', so the method can be used directly as a
	 * sanitize_callback, which passes the meta key as the second argument. Use a closure
	 * for the other types, i.e. fn( $value ) => Convert::to_focalpoint( $value, 'object' ).
	 * Don't use the method directly for a meta key named 'object', 'array' or 'css'.
	 *
	 * @param mixed  $value The focal point value.
	 * @param string $type  The post meta type 'string', 'object' or 'array', or 'css' for a CSS position string.
	 *
	 * @return string|array The normalized value, or an empty value if the value cannot be parsed.
	 */
	public static function to_focalpoint( mixed $value, string $type = 'string' ): string|array {
		if ( is_array( $value ) || is_object( $value ) ) {
			$value = (array) $value;
			$parts = array_key_exists( 'x', $value ) ? [ $value['x'], $value['y'] ?? null ] : array_values( $value );
		} else {
			$parts = preg_split( '/[\s,]+/', trim( static::to_string( $value ) ) );
		}

		$point = [];

		foreach ( [ 'x', 'y' ] as $index => $axis ) {
			$part    = $parts[ $index ] ?? null;
			$part    = is_string( $part ) ? trim( $part ) : $part;
			$percent = is_string( $part ) && str_ends_with( $part, '%' );
			$number  = $percent ? substr( $part, 0, -1 ) : $part;

			// A numeric string can still overflow to +/-INF (e.g. "1e400").
			if ( 2 === count( $parts ) && is_numeric( $number ) && is_finite( floatval( $number ) ) ) {
				$fraction       = $percent ? floatval( $number ) / 100 : floatval( $number );
				$point[ $axis ] = round( max( 0, min( 1, $fraction ) ), static::FOCALPOINT_PRECISION );
			}
		}

		$valid = 2 === count( $point );

		return match ( $type ) {
			'object' => $valid ? $point : [],
			'array'  => $valid ? array_values( $point ) : [],
			'css'    => $valid ? sprintf( '%s%% %s%%', round( $point['x'] * 100 ), round( $point['y'] * 100 ) ) : '',
			default  => $valid ? join( ',', $point ) : '',
		};
	}

	/**
	 * Converts a value to a hex color, with an optional alpha channel.
	 *
	 * Accepts #rgb, #rgba, #rrggbb and #rrggbbaa, like the block editor's color picker with alpha enabled. Unlike
	 * sanitize_hex_color(), which drops a color with alpha, so it can be used as a sanitize_callback for color fields.
	 *
	 * @param mixed $value The color value.
	 *
	 * @return string The hex color, or '' if it isn't one.
	 */
	public static function to_color( mixed $value ): string {
		$value = trim( static::to_string( $value ) );
		return preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value ) ? $value : '';
	}

	/**
	 * Converts a value to a media attachment ID or an external media URL.
	 *
	 * A string of digits is an attachment ID, anything else is a URL. IDs are
	 * returned as a positive integer string and URLs are sanitized with
	 * `sanitize_url()`.
	 *
	 * @param mixed $value The stored media ID or URL.
	 *
	 * @return string The attachment ID or URL, or '' if the value is empty or invalid.
	 */
	public static function to_media( mixed $value ): string {
		$value = trim( static::to_string( $value ) );

		if ( ctype_digit( $value ) ) {
			$id = absint( $value );
			return $id ? strval( $id ) : '';
		}
		return sanitize_url( $value );
	}

	/**
	 * Parses a date/time value and formats it using the given PHP date format string.
	 *
	 * Numeric values (int or numeric string) are treated as Unix timestamps and
	 * formatted in the WordPress timezone. All other values are parsed as date
	 * strings via date_create() — ISO 8601, MySQL datetime, etc. — interpreted in
	 * the WordPress timezone, and a value with an offset is converted to it. Returns
	 * the original value unchanged when it is empty, cannot be parsed or is a date
	 * that doesn't exist, i.e. 2026-02-30.
	 *
	 * @param mixed  $value The stored date/time value to parse.
	 * @param string $format A PHP date() format string.
	 *
	 * @return mixed The formatted date string, or the original value if it cannot be parsed.
	 */
	protected static function parse_date( mixed $value, string $format ): mixed {
		if ( is_numeric( $value ) ) {
			$dt = new DateTime( 'now', wp_timezone() );
			$dt->setTimestamp( (int) $value );
			return $dt->format( $format );
		}

		$str = static::to_string( $value );

		// PHP only warns about a date that doesn't exist, and rolls it over, i.e. 2026-02-30 to 2 March.
		if ( empty( $str ) || date_parse( $str )['warning_count'] ) {
			return $value;
		}

		// A value with an offset is shown in the site's time, as a save stores it.
		$dt = date_create( $str, wp_timezone() );
		return $dt ? $dt->setTimezone( wp_timezone() )->format( $format ) : $value;
	}
}
