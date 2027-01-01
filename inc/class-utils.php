<?php
/**
 * Plugin helpers and utilities.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin helpers and utilities.
 */
class Utils {

	/**
	 * Checks if the given meta or setting args contain a valid field definition.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return bool True if a valid field definition exists, false otherwise.
	 */
	public static function has_field( array $args ): bool {
		return (bool) static::get_field_type( $args );
	}

	/**
	 * Checks if the given meta args contain a valid column definition.
	 *
	 * @param array $args The meta args.
	 *
	 * @return bool True if a valid column definition exists, false otherwise.
	 */
	public static function has_column( array $args ): bool {
		return isset( $args['column'] ) && false !== $args['column'];
	}

	/**
	 * Gets the field label from the given meta or settings args.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return string The field label or an empty string if not found.
	 */
	public static function get_label( array $args ): string {
		if ( is_string( $args['label'] ?? null ) ) {
			return $args['label'];
		}
		return '';
	}

	/**
	 * Gets the field description from the given meta or settings args.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return string The field description or an empty string if not found.
	 */
	public static function get_description( array $args ): string {
		if ( is_string( $args['description'] ?? null ) ) {
			return $args['description'];
		}
		return '';
	}

	/**
	 * Filters a description, allowing the inline HTML a paragraph can contain.
	 *
	 * Descriptions are displayed inside a paragraph, so block elements like <p>, <ul> and <div> are removed. The allowed
	 * tags are those of wp_kses_post() that a paragraph can contain (the HTML phrasing content, with MathML), with
	 * WordPress's own attributes for each. The obsolete tags acronym, big, font, strike and tt are left out.
	 *
	 * @param string $description The description.
	 *
	 * @return string The filtered description.
	 */
	public static function kses_description( string $description ): string {
		static $allowed = [];

		if ( empty( $allowed ) ) {
			// The tags and attributes are WordPress's own, like for wp_kses_post().
			$allowed = array_intersect_key( wp_kses_allowed_html( 'post' ), array_flip( [
				'a',
				'abbr',
				'annotation',
				'area',
				'audio',
				'b',
				'bdo',
				'br',
				'button',
				'cite',
				'code',
				'data',
				'del',
				'dfn',
				'em',
				'i',
				'img',
				'ins',
				'kbd',
				'label',
				'map',
				'mark',
				'math',
				'menclose',
				'merror',
				'meter',
				'mfrac',
				'mi',
				'mmultiscripts',
				'mn',
				'mo',
				'mover',
				'mpadded',
				'mphantom',
				'mprescripts',
				'mroot',
				'mrow',
				'ms',
				'mspace',
				'msqrt',
				'mstyle',
				'msub',
				'msubsup',
				'msup',
				'mtable',
				'mtd',
				'mtext',
				'mtr',
				'munder',
				'munderover',
				'object',
				'progress',
				'q',
				'rb',
				'rp',
				'rt',
				'rtc',
				'ruby',
				's',
				'samp',
				'semantics',
				'small',
				'span',
				'strong',
				'sub',
				'sup',
				'textarea',
				'time',
				'track',
				'u',
				'var',
				'video',
				'wbr',
			] ) );
		}

		return wp_kses( $description, $allowed );
	}

	/**
	 * Gets the field type from the given meta or settings args.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return string The field type or an empty string if not found.
	 */
	public static function get_field_type( array $args ): string {
		if ( is_string( $args['field']['type'] ?? null ) ) {
			return $args['field']['type'];
		}
		return '';
	}

	/**
	 * Gets the field section key from the given meta or settings args.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return string The field section key, or 'default' if not present.
	 */
	public static function get_field_section( array $args ): string {
		if ( is_string( $args['field']['section'] ?? null ) ) {
			return $args['field']['section'];
		}
		return 'default';
	}

	/**
	 * Gets the separator from the given meta or settings args.
	 *
	 * The default is a newline for a list, and a comma for any other field.
	 *
	 * @param array       $args The meta or setting args.
	 * @param string|null $fallback The default separator, null for the field type's.
	 *
	 * @return string The separator.
	 */
	public static function get_field_separator( array $args, string|null $fallback = null ): string {
		$field_type = static::get_field_type( $args );
		$default    = 'list' === $field_type ? "\n" : ',';
		$separator  = $args['field']['separator'] ?? $fallback ?? $default;

		return apply_filters( 'peroks_meta_fields_columns/separator', $separator, $field_type, $args );
	}

	/**
	 * Resolves the option keys for the options of a radio, dropdown or multibox field.
	 *
	 * Options are given as $key => $value pairs. By default ('auto'), when an options array's
	 * keys are purely sequential integers starting at 0 — indistinguishable from a plain,
	 * unkeyed list, e.g. one parsed from a comma-separated options string — the array value
	 * itself is used as the submitted value. Set $store to 'key' or 'value' to make the intended
	 * submitted value explicit instead of relying on that guess.
	 *
	 * @param array  $options The option key => value pairs (or a plain, unkeyed value list).
	 * @param string $store   'key', 'value', or 'auto' to fall back to the array_is_list() guess.
	 *
	 * @return array<int|string> The resolved option keys, one per $options entry, in the same order.
	 */
	public static function get_option_keys( array $options, string $store ): array {
		return match ( $store ) {
			'key'   => array_keys( $options ),
			'value' => array_values( $options ),
			default => array_is_list( $options ) ? $options : array_keys( $options ),
		};
	}

	/**
	 * Gets the options of a radio, dropdown or multibox field as value and label pairs.
	 *
	 * The value is the option key the control submits, see get_option_keys().
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return array<array{
	 *     value: int|string,
	 *     label: mixed
	 * }> The options in their order, empty when the field has none.
	 */
	public static function get_field_options( array $args ): array {
		$options = Convert::to_array( $args['field']['options'] ?? [], static::get_field_separator( $args ) );
		$keys    = static::get_option_keys( $options, $args['field']['store'] ?? 'auto' );

		return array_map( fn( int|string $value, mixed $label ): array => [
			'value' => $value,
			'label' => $label,
		], $keys, $options );
	}

	/**
	 * Generates a field class from the given field type.
	 *
	 * @param string $field_type The field type.
	 *
	 * @return string The field class.
	 */
	public static function get_field_class( string $field_type ): string {
		return sprintf( 'peroks-meta-fields-columns-field %s-field-type', Convert::to_kebab( $field_type ) );
	}

	/**
	 * Generates a field control ID from the given meta or setting key.
	 *
	 * @param string $key The meta or setting key.
	 */
	public static function get_field_control_id( string $key ): string {
		return Convert::to_kebab( $key );
	}

	/**
	 * Generates a field control class from the given meta or setting args.
	 *
	 * @param array  $args The meta or setting args.
	 * @param string $fallback The fallback class to use when no attribute class is set.
	 *
	 * @return string The field control class.
	 */
	public static function get_field_control_class( array $args, string $fallback = '' ): string {
		$field_type  = static::get_field_type( $args );
		$field_class = sprintf( 'peroks-meta-fields-columns-field__control %s-field-control', Convert::to_kebab( $field_type ) );
		return Convert::to_classes( $field_class, $args['field']['attributes']['class'] ?? $fallback );
	}

	/**
	 * Generates a description ID for the given key and args.
	 *
	 * @param string $key The meta or setting key.
	 * @param array  $args The meta or setting args.
	 *
	 * @return string The description ID or an empty string if no description exists.
	 */
	public static function get_field_description_id( string $key, array $args ): string {
		if ( static::get_description( $args ) ) {
			return sprintf( '%s-description', Convert::to_kebab( $key ) );
		}
		return '';
	}

	/**
	 * Gets the binding of a meta or setting key, as passed to the other fields of its binding group.
	 *
	 * @param string $key The bound meta or setting key.
	 * @param array  $args The bound meta or setting args.
	 *
	 * @return array{
	 *     key: string,
	 *     type: string,
	 *     label: string,
	 *     description: string
	 * } The bound key, its registered type, label and description.
	 */
	public static function get_binding( string $key, array $args ): array {
		return [
			'key'         => $key,
			'type'        => $args['type'] ?? 'string',
			'label'       => static::get_label( $args ),
			'description' => static::get_description( $args ),
		];
	}

	/**
	 * Gets the attributes marking a bound field for the classic admin bindings script.
	 *
	 * A field type that supports bindings adds them to the root element of its
	 * control, see the bindings in src/classic/index.js.
	 *
	 * @param string $key The meta or setting key.
	 * @param array  $args The meta or setting args, with resolved bindings.
	 *
	 * @return array The data-field and data-bindings attributes, or an empty array for an unbound field.
	 */
	public static function get_binding_attributes( string $key, array $args ): array {
		// The keys of the other fields of the binding group, keyed by their field type.
		$bindings = array_map( fn( array $binding ): string => $binding['key'], $args['field']['bindings'] ?? [] );

		if ( $bindings ) {
			return [
				'data-field'    => $key,
				'data-bindings' => wp_json_encode( $bindings ),
			];
		}
		return [];
	}

	/**
	 * Generates a section ID from the given section key.
	 *
	 * @param string $section_key The section key.
	 *
	 * @return string The generated section ID.
	 */
	public static function get_section_id( string $section_key ): string {
		return Convert::to_kebab( $section_key );
	}

	/**
	 * Gets the section class.
	 *
	 * @return string The section class.
	 */
	public static function get_section_class(): string {
		return 'peroks-meta-fields-columns-section';
	}

	/**
	 * Checks if a color field has an alpha channel, the `enableAlpha` attribute of the opacity slider.
	 *
	 * It is on by default, except for a field with WordPress's sanitize_hex_color() as its sanitize_callback, which
	 * drops a color with alpha and would save an empty value. The `enableAlpha` attribute decides if it is set.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return bool True if the color field has an alpha channel.
	 */
	public static function has_color_alpha( array $args ): bool {
		$drops_alpha = 'sanitize_hex_color' === ( $args['sanitize_callback'] ?? null );
		return boolval( $args['field']['attributes']['enableAlpha'] ?? ! $drops_alpha );
	}

	/**
	 * Gets the presets of a color or gradient palette field, grouped by origin like core's own pickers.
	 *
	 * The groups are the theme's, WordPress's own only if the theme keeps them, and the ones added in Global Styles. With
	 * `options`, a list of slugs, there is one group of just those presets in that order. A single group has no name,
	 * since a heading would only repeat the label of the field.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return array<array{
	 *     name: string,
	 *     presets: array<array{ name: string, slug: string, value: string }>
	 * }> The groups with presets, empty without any.
	 */
	public static function get_presets( array $args ): array {
		$is_gradient = 'gradient-palette' === static::get_field_type( $args );
		$property    = $is_gradient ? 'gradient' : 'color';
		$presets     = (array) wp_get_global_settings( [ 'color', $is_gradient ? 'gradients' : 'palette' ] );
		$has_default = wp_get_global_settings( [ 'color', $is_gradient ? 'defaultGradients' : 'defaultPalette' ] );

		$origins = [
			'theme'   => _x( 'Theme', 'Indicates this palette comes from the theme.', 'peroks-meta-fields-columns' ),
			'default' => _x( 'Default', 'Indicates this palette comes from WordPress.', 'peroks-meta-fields-columns' ),
			'custom'  => _x( 'Custom', 'Indicates this palette is created by the user.', 'peroks-meta-fields-columns' ),
		];

		$groups = [];

		foreach ( $origins as $origin => $name ) {
			$list = ( 'default' === $origin && ! $has_default ) ? [] : ( $presets[ $origin ] ?? [] );
			$list = array_map( fn( array $preset ): array => [
				'name'  => strval( $preset['name'] ?? $preset['slug'] ),
				'slug'  => (string) $preset['slug'],
				'value' => (string) $preset[ $property ],
			], $list );

			if ( $list ) {
				$groups[] = [
					'name'    => $name,
					'presets' => $list,
				];
			}
		}

		$slugs = array_map( 'strval', array_column( static::get_field_options( $args ), 'value' ) );

		if ( $slugs ) {
			// The first preset with a slug, as in the block editor: the theme's before one of the same slug in Global Styles.
			$by_slug = array_column( array_reverse( array_merge( ...array_column( $groups, 'presets' ) ) ), null, 'slug' );
			$list    = array_values( array_filter( array_map( fn( string $slug ): array|null => $by_slug[ $slug ] ?? null, $slugs ) ) );
			$groups  = $list ? [
				[
					'name'    => '',
					'presets' => $list,
				],
			] : [];
		}

		if ( 1 === count( $groups ) ) {
			$groups[0]['name'] = '';
		}

		return $groups;
	}

	/**
	 * Gets the column name from the given meta args.
	 *
	 * @param array $meta_args The meta args.
	 *
	 * @return string The column name.
	 */
	public static function get_column_name( array $meta_args ): string {
		$label = static::get_label( $meta_args );
		return $meta_args['column']['name'] ?? $label;
	}

	/**
	 * Gets the type to sort a column by its meta value, so that numbers sort as numbers, i.e. 2 before 10.
	 *
	 * @param array $meta_args The meta args.
	 *
	 * @return string The type of the meta query clause: `NUMERIC` for an integer, `DECIMAL` for a number, else empty,
	 *                which leaves the query as it is.
	 */
	public static function get_column_sort_type( array $meta_args ): string {
		return match ( $meta_args['type'] ?? '' ) {
			'integer' => 'NUMERIC',
			'number'  => 'DECIMAL(40,10)',
			default   => '',
		};
	}

	/**
	 * Gets the column position within the existing columns.
	 *
	 * @param array $columns The existing columns.
	 * @param array $args The meta args containing the column definition.
	 *
	 * @return int The position index to insert the column at.
	 */
	public static function get_column_position( array $columns, array $args ): int {
		$position = $args['column']['position'] ?? count( $columns );

		if ( is_string( $position ) ) {
			$parts = array_map( 'trim', explode( ' ', $position ) );
			$after = false;

			if ( count( $parts ) > 1 ) {
				$after    = 'after' === $parts[0];
				$position = $parts[1];
			}

			$index    = array_search( $position, array_keys( $columns ), true );
			$position = match ( true ) {
				is_int( $index ) && $after => $index + 1,
				is_int( $index ) => $index,
				default => intdiv( count( $columns ), 2 ),
			};
		}

		return (int) $position;
	}

	/**
	 * Inserts a single column into an array of columns.
	 *
	 * @param array $columns The existing columns.
	 * @param array $insert A single column key/name pair to insert.
	 * @param array $meta_args The meta args containing the column definition.
	 */
	public static function insert_column( array &$columns, array $insert, array $meta_args ): void {
		$index   = static::get_column_position( $columns, $meta_args );
		$columns = array_merge( array_slice( $columns, 0, $index ), $insert, array_slice( $columns, $index ) );
	}

	/**
	 * Checks if a string, or every string in an array, is valid UTF-8.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool False if a string is invalid, true otherwise, also for other types.
	 */
	public static function is_valid_utf8( mixed $value ): bool {
		if ( is_array( $value ) ) {
			return array_all( $value, [ static::class, 'is_valid_utf8' ] );
		}

		// Like core, only a string on a UTF-8 site is checked.
		return is_string( $value ) && is_utf8_charset() ? wp_is_valid_utf8( $value ) : true;
	}

	/**
	 * Checks for a WP_Error at any depth. Core leaves one in the place of each part that it refuses.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True if the value is or holds a WP_Error.
	 */
	public static function has_error( mixed $value ): bool {
		if ( is_array( $value ) ) {
			return array_any( $value, [ static::class, 'has_error' ] );
		}
		return is_wp_error( $value );
	}
}
