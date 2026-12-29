<?php
/**
 * Checks a definition and brings it into its stored shape.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use DateTime;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Checks a definition and brings it into its stored shape.
 *
 * It checks the input against what the site offers, see `Catalog`, and against the other definitions, which it is
 * given, so it needs no storage. It reports every problem at once.
 */
class Validator {
	use Singleton;

	/**
	 * Validates a definition and brings it into its stored shape.
	 *
	 * @param array   $input  The submitted definition.
	 * @param string  $id     The ID of the definition.
	 * @param array[] $others All the stored definitions, to find one that has the same meta key.
	 *
	 * @return array|WP_Error The definition or an error listing every problem, one per line.
	 */
	public function normalize( array $input, string $id, array $others ): array|WP_Error {
		$problems    = [];
		$object_type = strval( $input['object'] ?? '' );
		$key         = trim( strval( $input['key'] ?? '' ) );
		$subtypes    = array_values( array_unique( array_map( 'strval', (array) ( $input['subtypes'] ?? [] ) ) ) );
		$meta        = $this->normalize_meta( $input['meta'] ?? null, $object_type, $problems );
		$field       = $this->normalize_field( $input['field'] ?? null, $object_type, $meta, $problems );
		$column      = $this->normalize_column( $input['column'] ?? null, $problems );
		$label       = sanitize_text_field( strval( $input['label'] ?? '' ) );

		if ( ! in_array( $object_type, Definitions::OBJECTS, true ) ) {
			$problems[] = __( 'Choose post, term or user meta.', 'peroks-meta-fields-columns' );
		}

		$is_defined = $field || $column;

		if ( ! $is_defined ) {
			$problems[] = __( 'Add a field, a column or both.', 'peroks-meta-fields-columns' );
		}

		// The default is cleaned the way a saved value is.
		if ( $meta && ! is_null( $meta['default'] ) ) {
			$meta['default'] = $this->clean_default( $meta, $field, $problems );
		}

		// Core refuses to register meta with a default that its schema does not accept, i.e. one that is not an option.
		if ( $meta && ! is_null( $meta['default'] ) ) {
			$valid = rest_validate_value_from_schema( $meta['default'], Field_Types::get_schema( $meta, $field ), __( 'The default value', 'peroks-meta-fields-columns' ) );

			if ( is_wp_error( $valid ) ) {
				$problems[] = $valid->get_error_message();
			}
		}

		array_push( $problems, ...$this->validate_subtypes( $object_type, $subtypes ) );
		array_push( $problems, ...$this->validate_key( $object_type, $subtypes, $key, $meta, $field, $label, $id, $others ) );

		if ( $problems ) {
			$message = join( "\n", array_unique( $problems ) );
			return new WP_Error( 'peroks_meta_fields_columns_invalid', $message, [ 'status' => 400 ] );
		}

		return [
			'id'             => $id,
			'plugin_version' => Plugin::version(),
			'object'         => $object_type,
			'subtypes'       => $subtypes,
			'key'            => $key,
			'label'          => $label,
			'description'    => sanitize_text_field( strval( $input['description'] ?? '' ) ),
			'meta'           => $meta,
			'field'          => $field,
			'column'         => $column,
		];
	}

	/**
	 * Cleans a default value with the sanitize callback of its field type, as a saved value is, so that a textarea keeps
	 * its line breaks and a rich text its markup.
	 *
	 * A default that the callback empties, i.e. an email that is none, is a problem. So is a time that doesn't exist,
	 * as the REST schema of a time only checks the digits.
	 *
	 * @param array      $meta     The meta type and default of a new meta key.
	 * @param array|null $field    The field of the definition.
	 * @param string[]   $problems The problems found so far, added to by reference.
	 *
	 * @return mixed The cleaned default, or null when the field type cannot store the value type.
	 */
	protected function clean_default( array $meta, array|null $field, array &$problems ): mixed {
		$field_type = Field_Types::get( $field['type'] ?? '' );

		if ( $field_type && ! in_array( $meta['type'], $field_type['types'], true ) ) {
			// normalize_field() has reported the mismatch. The field type's callback may not take this value type.
			return null;
		}

		$default  = $meta['default'];
		$clean    = Sanitizers::get_sanitize_callback( $field['type'] ?? null, $meta['type'] )( $default );
		$is_time  = 'time' === ( $field['type'] ?? '' );
		$time     = $is_time ? DateTime::createFromFormat( '!H:i', $default ) : null;
		$is_valid = '' !== $clean && ( ! $is_time || ( $time && $time->format( 'H:i' ) === $default ) );

		if ( $is_valid ) {
			return $clean;
		}

		$problems[] = __( 'The default value is not valid for this field type.', 'peroks-meta-fields-columns' );
		return $default;
	}

	/**
	 * Validates the post types or taxonomies of a definition.
	 *
	 * @param string   $object_type The object type.
	 * @param string[] $subtypes    The post types or taxonomies.
	 *
	 * @return string[] The problems.
	 */
	protected function validate_subtypes( string $object_type, array $subtypes ): array {
		$problems = [];

		foreach ( $subtypes as $subtype ) {
			$exists = match ( $object_type ) {
				'post'  => post_type_exists( $subtype ),
				'term'  => taxonomy_exists( $subtype ),
				default => false,
			};

			if ( ! $exists ) {
				/* translators: %s: a post type or taxonomy name. */
				$problems[] = sprintf( __( '"%s" does not exist.', 'peroks-meta-fields-columns' ), $subtype );
			}
		}
		return $problems;
	}

	/**
	 * Validates the meta key of a definition against the registered meta and the other definitions.
	 *
	 * @param string     $object_type The object type.
	 * @param string[]   $subtypes    The post types or taxonomies.
	 * @param string     $key         The meta key.
	 * @param array|null $meta        The meta type and default of a new meta key, null for a registered one.
	 * @param array|null $field       The field.
	 * @param string     $label       The label.
	 * @param string     $id          The ID of the definition.
	 * @param array[]    $others      All the stored definitions.
	 *
	 * @return string[] The problems.
	 */
	protected function validate_key( string $object_type, array $subtypes, string $key, array|null $meta, array|null $field, string $label, string $id, array $others ): array {
		$problems = [];

		if ( '' === $key ) {
			return [ __( 'The meta key is required.', 'peroks-meta-fields-columns' ) ];
		}

		if ( $meta ) {
			$is_valid = sanitize_key( $key ) === $key && ! str_starts_with( $key, '_' );
			$by_code  = $this->get_registered_types( $object_type, $subtypes, $key );

			if ( ! $is_valid ) {
				$problems[] = __( 'Use lowercase letters, digits, hyphens and underscores in the meta key, and do not start with an underscore.', 'peroks-meta-fields-columns' );
			}

			// The meta key column of the meta tables holds 255 characters, and a longer key is cut short or refused.
			if ( strlen( $key ) > 255 ) {
				$problems[] = __( 'The meta key can have at most 255 characters.', 'peroks-meta-fields-columns' );
			}

			if ( 'user' === $object_type && $this->is_core_user_key( $key ) ) {
				$problems[] = __( 'This meta key is used by WordPress and cannot be defined here.', 'peroks-meta-fields-columns' );
			}

			if ( $by_code ) {
				$problems[] = __( 'This meta key is already registered by code. Choose it from the registered meta keys instead.', 'peroks-meta-fields-columns' );
			}

			if ( '' === $label ) {
				$problems[] = __( 'The label is required.', 'peroks-meta-fields-columns' );
			}
		} else {
			$types = $this->get_registered_types( $object_type, $subtypes, $key );

			if ( ! $types ) {
				$problems[] = __( 'This meta key is not registered.', 'peroks-meta-fields-columns' );
			}

			$field_type = Field_Types::get( $field['type'] ?? '' );
			$rejected   = array_diff( $types, $field_type['types'] ?? $types );

			if ( $rejected ) {
				/* translators: 1: a field type name, 2: a value type like string or integer. */
				$problems[] = sprintf( __( 'The field type "%1$s" cannot store the registered value type "%2$s".', 'peroks-meta-fields-columns' ), $field_type['label'], join( ', ', $rejected ) );
			}
		}

		foreach ( $others as $other ) {
			$is_same   = $other['object'] === $object_type && $other['key'] === $key && $other['id'] !== $id;
			$is_scoped = $subtypes && $other['subtypes'];
			$overlaps  = ! $is_scoped || array_intersect( $subtypes, $other['subtypes'] );

			if ( $is_same && $overlaps ) {
				$problems[] = __( 'There is already a definition for this meta key.', 'peroks-meta-fields-columns' );
			}
		}

		return $problems;
	}

	/**
	 * Checks if a user meta key is one of the keys that WordPress keeps the capabilities and sessions of a user in.
	 *
	 * A field on such a key lets users overwrite their own capabilities, and a value that isn't a list of them leaves the
	 * user without any. Core's keys start with the table prefix: `wp_capabilities`, `wp_2_capabilities`, `wp_user_level`.
	 *
	 * @param string $key The meta key.
	 *
	 * @return bool True if WordPress uses the key.
	 */
	protected function is_core_user_key( string $key ): bool {
		global $wpdb;

		$has_prefix = str_starts_with( $key, $wpdb->base_prefix );
		$is_role    = str_ends_with( $key, 'capabilities' ) || str_ends_with( $key, 'user_level' );

		return ( $has_prefix && $is_role ) || 'session_tokens' === $key;
	}

	/**
	 * Gets the meta types a key is registered with by code.
	 *
	 * @param string   $object_type The object type.
	 * @param string[] $subtypes    The post types or taxonomies, empty for all.
	 * @param string   $key         The meta key.
	 *
	 * @return string[] The meta types, empty if the key isn't registered.
	 */
	protected function get_registered_types( string $object_type, array $subtypes, string $key ): array {
		$types = [];

		foreach ( array_merge( [ '' ], $subtypes ?: Catalog::instance()->get_subtypes( $object_type ) ) as $subtype ) {
			$args = get_registered_meta_keys( $object_type, $subtype )[ $key ] ?? null;

			if ( is_array( $args ) && ! Registry::instance()->is_own( $object_type, $subtype, $key ) ) {
				$types[] = strval( $args['type'] ?? 'string' );
			}
		}
		return array_values( array_unique( $types ) );
	}

	/**
	 * Normalizes the meta type, default and REST availability of a new meta key.
	 *
	 * @param mixed    $meta        The submitted meta.
	 * @param string   $object_type The object type.
	 * @param string[] $problems    The problems found so far, added to by reference.
	 *
	 * @return array|null The meta, or null for a registered meta key.
	 */
	protected function normalize_meta( mixed $meta, string $object_type, array &$problems ): array|null {
		if ( ! is_array( $meta ) ) {
			return null;
		}

		$type         = strval( $meta['type'] ?? '' );
		$is_post      = 'post' === $object_type;
		$show_in_rest = rest_sanitize_boolean( $meta['show_in_rest'] ?? $is_post );

		if ( ! in_array( $type, Definitions::META_TYPES, true ) ) {
			$problems[] = __( 'Choose a value type.', 'peroks-meta-fields-columns' );
			return [
				'type'         => 'string',
				'default'      => null,
				'show_in_rest' => $show_in_rest,
			];
		}

		// A default that doesn't fit a number or integer type is reported, not dropped or cut to a whole number.
		$default   = $meta['default'] ?? null;
		$has_value = ! in_array( $default, [ null, '' ], true );
		$is_whole  = is_numeric( $default ) && false !== filter_var( $default, FILTER_VALIDATE_INT );

		if ( $has_value && 'integer' === $type && ! $is_whole ) {
			$problems[] = __( 'The default value must be a whole number.', 'peroks-meta-fields-columns' );
		}

		if ( $has_value && 'number' === $type && ! is_numeric( $default ) ) {
			$problems[] = __( 'The default value must be a number.', 'peroks-meta-fields-columns' );
		}

		$default = match ( $type ) {
			'string'  => is_scalar( $default ) ? trim( (string) $default ) : null,
			'integer' => is_numeric( $default ) ? (int) $default : null,
			'number'  => is_numeric( $default ) ? (float) $default : null,
			'boolean' => is_null( $default ) ? null : rest_sanitize_boolean( $default ),
			default   => null,
		};

		return [
			'type'         => $type,
			'default'      => '' === $default ? null : $default,
			'show_in_rest' => $show_in_rest,
		];
	}

	/**
	 * Normalizes the field of a definition.
	 *
	 * @param mixed      $field       The submitted field.
	 * @param string     $object_type The object type.
	 * @param array|null $meta        The normalized meta of a new meta key.
	 * @param string[]   $problems    The problems found so far, added to by reference.
	 *
	 * @return array|null The field, or null if there is none.
	 */
	protected function normalize_field( mixed $field, string $object_type, array|null $meta, array &$problems ): array|null {
		if ( ! is_array( $field ) ) {
			return null;
		}

		$name       = strval( $field['type'] ?? '' );
		$field_type = Field_Types::get( $name );

		if ( is_null( $field_type ) ) {
			$problems[] = __( 'Choose a field type.', 'peroks-meta-fields-columns' );
			return null;
		}

		if ( ! Field_Types::supports_object( $field_type, $object_type ) ) {
			/* translators: %s: a field type name. */
			$problems[] = sprintf( __( 'The field type "%s" cannot be used for this kind of meta.', 'peroks-meta-fields-columns' ), $field_type['label'] );
		}

		if ( $meta && ! in_array( $meta['type'], $field_type['types'], true ) ) {
			/* translators: 1: a field type name, 2: a value type like string or integer. */
			$problems[] = sprintf( __( 'The field type "%1$s" cannot store the value type "%2$s".', 'peroks-meta-fields-columns' ), $field_type['label'], $meta['type'] );
		}

		return [
			'type'       => $name,
			'priority'   => intval( $field['priority'] ?? 10 ),
			'attributes' => $this->normalize_attributes( (array) ( $field['attributes'] ?? [] ), $field_type, $problems ),
			'options'    => $this->normalize_options( (array) ( $field['options'] ?? [] ), $field_type, $meta, $problems ),
		];
	}

	/**
	 * Normalizes the HTML attributes of a field, keeping only those the field type accepts.
	 *
	 * @param array    $attributes The submitted attributes.
	 * @param array    $field_type The field type.
	 * @param string[] $problems   The problems found so far, added to by reference.
	 *
	 * @return array The attributes.
	 */
	protected function normalize_attributes( array $attributes, array $field_type, array &$problems ): array {
		$result = [];

		foreach ( $field_type['attributes'] ?? [] as $name => $type ) {
			$value = $attributes[ $name ] ?? null;

			if ( is_null( $value ) || '' === $value ) {
				continue;
			}

			if ( 'boolean' === $type ) {
				$result[ $name ] = rest_sanitize_boolean( $value );
			} elseif ( 'number' === $type && is_numeric( $value ) ) {
				$result[ $name ] = $value + 0;
			} elseif ( 'string' === $type && is_scalar( $value ) ) {
				$result[ $name ] = sanitize_text_field( (string) $value );
			} else {
				/* translators: %s: an attribute name like min. */
				$problems[] = sprintf( __( 'The value of "%s" is not valid.', 'peroks-meta-fields-columns' ), $name );
			}
		}

		$post_type = $result['post_type'] ?? '';

		if ( $post_type && ! post_type_exists( $post_type ) ) {
			/* translators: %s: a post type or taxonomy name. */
			$problems[] = sprintf( __( '"%s" does not exist.', 'peroks-meta-fields-columns' ), $post_type );
		}

		return $result;
	}

	/**
	 * Normalizes the options of a dropdown, radio buttons or checkboxes field.
	 *
	 * @param array      $options    The submitted options, a list of value and label pairs.
	 * @param array      $field_type The field type.
	 * @param array|null $meta       The normalized meta of a new meta key.
	 * @param string[]   $problems   The problems found so far, added to by reference.
	 *
	 * @return array The options.
	 */
	protected function normalize_options( array $options, array $field_type, array|null $meta, array &$problems ): array {
		if ( empty( $field_type['options'] ) ) {
			return [];
		}

		$result = [];

		foreach ( $options as $option ) {
			$value   = $option['value'] ?? '';
			$label   = $option['label'] ?? '';
			$is_text = is_scalar( $value ) && is_scalar( $label );
			$value   = $is_text ? sanitize_text_field( strval( $value ) ) : '';
			$label   = $is_text ? sanitize_text_field( strval( $label ) ) : '';

			if ( '' === $value || '' === $label ) {
				continue;
			}

			if ( 'integer' === ( $meta['type'] ?? '' ) && false === filter_var( $value, FILTER_VALIDATE_INT ) ) {
				/* translators: %s: an option value. */
				$problems[] = sprintf( __( 'The option value "%s" must be a whole number.', 'peroks-meta-fields-columns' ), $value );
			}

			if ( isset( $result[ $value ] ) ) {
				/* translators: %s: an option value. */
				$problems[] = sprintf( __( 'The option value "%s" is used twice.', 'peroks-meta-fields-columns' ), $value );
			}

			$result[ $value ] = [
				'value' => $value,
				'label' => $label,
			];
		}

		if ( ! $result ) {
			$problems[] = __( 'Add at least one option with a value and a label.', 'peroks-meta-fields-columns' );
		}

		return array_values( $result );
	}

	/**
	 * Normalizes the column of a definition.
	 *
	 * @param mixed    $column   The submitted column.
	 * @param string[] $problems The problems found so far, added to by reference.
	 *
	 * @return array|null The column, or null if there is none.
	 */
	protected function normalize_column( mixed $column, array &$problems ): array|null {
		if ( ! is_array( $column ) ) {
			return null;
		}

		$position = $column['position'] ?? null;

		if ( is_string( $position ) && is_numeric( $position ) ) {
			$position = (int) $position;
		}

		if ( is_string( $position ) ) {
			$position = sanitize_text_field( $position );
			$is_valid = str_starts_with( $position, 'before ' ) || str_starts_with( $position, 'after ' );

			if ( ! $is_valid ) {
				$problems[] = __( 'Use a number, "before <column>" or "after <column>" as the column position.', 'peroks-meta-fields-columns' );
			}
		}

		$has_position = is_int( $position ) || is_string( $position );

		return [
			'name'       => sanitize_text_field( strval( $column['name'] ?? '' ) ),
			'position'   => $has_position ? $position : null,
			'hidden'     => rest_sanitize_boolean( $column['hidden'] ?? false ),
			'sortable'   => rest_sanitize_boolean( $column['sortable'] ?? false ),
			'searchable' => rest_sanitize_boolean( $column['searchable'] ?? false ),
		];
	}
}
