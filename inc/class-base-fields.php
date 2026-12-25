<?php
/**
 * Abstract base class for handling meta and setting fields.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Abstract base class for handling meta and setting fields.
 */
abstract class Base_Fields {

	/**
	 * The field object type: 'setting' | 'user' | 'post' | 'term'.
	 */
	const OBJECT_TYPE = '';

	/**
	 * An array of registered meta or setting fields.
	 *
	 * @var array An associative array of meta or setting key/args.
	 */
	public array $fields = [];

	/**
	 * Gets the supported setting or meta field types.
	 *
	 * @return array The supported field types keyed by type.
	 */
	public static function get_field_types(): array {
		$object_type = static::OBJECT_TYPE;
		$field_types = Render::get_field_controls();
		return apply_filters( "peroks_meta_fields_columns/{$object_type}/field_types", $field_types );
	}

	/**
	 * Gets the names of the supported setting or meta field types.
	 *
	 * @return string[] The field type names.
	 */
	public static function get_field_type_names(): array {
		$fields = static::get_field_types();

		return array_map( function ( string $key, array $item ): string {
			return strval( $item['name'] ?? $key );
		}, array_keys( $fields ), $fields );
	}

	/**
	 * Checks if the given meta or setting args contain a supported field type.
	 *
	 * @param array $args The meta or setting args.
	 *
	 * @return bool True if the field type is supported, false otherwise.
	 */
	public static function has_field_type( array $args ): bool {
		if ( Utils::has_field( $args ) ) {
			$fields     = static::get_field_types();
			$field_type = Utils::get_field_type( $args );
			return isset( $fields[ $field_type ] );
		}
		return false;
	}

	/**
	 * Checks if registered meta is a field the current user can edit.
	 *
	 * The object is the post, term or user the meta belongs to. A field needs a supported field type and the
	 * capability to edit its meta key on the object, which runs the key's auth_callback (core's default denies a
	 * protected key starting with an underscore). A field the user can't edit isn't displayed, so it isn't saved either.
	 *
	 * @param string $key       The meta key.
	 * @param array  $args      The meta args.
	 * @param int    $object_id The ID of the post, term or user being edited, or 0 if it isn't known yet.
	 *
	 * @return bool True if the meta is a field the user can edit, false otherwise.
	 */
	protected static function can_edit_field( string $key, array $args, int $object_id = 0 ): bool {
		if ( static::has_field_type( $args ) ) {
			// Without an object (the add term form) there is nothing to check the capability against.
			return empty( $object_id ) || current_user_can( 'edit_' . static::OBJECT_TYPE . '_meta', $object_id, $key );
		}

		return false;
	}

	/**
	 * Reads the submitted values of the given fields from the posted form and sanitizes each by its field type.
	 *
	 * Only the fields are read, a field that isn't submitted is left out. A meta key with its own sanitize_callback is
	 * only checked for valid UTF-8: the callback runs when the value is stored. Each item of an array value, i.e. a
	 * multibox, is sanitized on its own.
	 *
	 * @param array  $fields  The meta fields: key/args.
	 * @param string $subtype The object subtype, i.e. the taxonomy, or an empty string for none.
	 *
	 * @return array The sanitized submitted values, keyed by meta key.
	 */
	protected static function sanitize_submitted_values( array $fields, string $subtype ): array {
		$values = [];

		foreach ( $fields as $key => $args ) {
			// The value is sanitized by the callback of its field type, a field that isn't submitted is left out.
			$value = filter_input( INPUT_POST, (string) $key, FILTER_CALLBACK, [
				'options' => static::get_input_sanitizer( (string) $key, $args, $subtype ),
			] );

			if ( isset( $value ) ) {
				$values[ $key ] = $value;
			}
		}

		return $values;
	}

	/**
	 * Gets the function that sanitizes a submitted string of a meta field.
	 *
	 * @param string $key     The meta key.
	 * @param array  $args    The meta args.
	 * @param string $subtype The object subtype, i.e. the taxonomy, or an empty string for none.
	 *
	 * @return callable The sanitize function.
	 */
	protected static function get_input_sanitizer( string $key, array $args, string $subtype ): callable {
		$object_type  = static::OBJECT_TYPE;
		$has_callback = has_filter( "sanitize_{$object_type}_meta_{$key}" );
		$has_callback = $has_callback || has_filter( "sanitize_{$object_type}_meta_{$key}_for_{$subtype}" );

		// The meta key has its own sanitize_callback, which core runs when the value is stored (sanitize_meta()).
		if ( $has_callback ) {
			return 'wp_check_invalid_utf8';
		}

		// Every field type has a sanitizer. A password is used as typed, like core's user password. Rich text is
		// filtered with wp_kses_post() unless the user has the unfiltered_html capability, as for post content. Any
		// other value keeps its line breaks and spaces.
		return match ( Utils::get_field_type( $args ) ) {
			'color'            => [ Convert::class, 'to_color' ],
			'color-palette',
			'gradient-palette' => 'sanitize_html_class',
			'email'            => 'sanitize_email',
			'media'            => [ Convert::class, 'to_media' ],
			'password'         => 'wp_check_invalid_utf8',
			'richtext'         => current_user_can( 'unfiltered_html' ) ? 'wp_check_invalid_utf8' : 'wp_kses_post',
			'url'              => 'esc_url_raw',
			default            => 'sanitize_textarea_field',
		};
	}

	/**
	 * Resolves the field bindings into binding groups.
	 *
	 * A field can bind to another field with the 'bind' property, i.e. a focal
	 * point binding to a media field, one bound key per field type. A field
	 * and the fields bound to it form a group. Every member of a valid group
	 * gets all other members in its 'bindings', keyed by their field type, so
	 * each field knows the others regardless of which one declared the
	 * binding. All fields are still rendered. An invalid binding is ignored.
	 *
	 * @param array $fields An associative array of meta or setting key/args with a field.
	 *
	 * @return array The fields with resolved bindings.
	 */
	protected static function resolve_bindings( array $fields ): array {
		$field_types = static::get_field_types();
		$groups      = [];

		foreach ( $fields as $key => $args ) {
			// Bindings are declared with `bind` on either field, a `bindings` map on a field is ignored.
			unset( $fields[ $key ]['field']['bindings'] );

			$target      = $args['field']['bind'] ?? null;
			$target_args = is_string( $target ) ? ( $fields[ $target ] ?? [] ) : [];
			$type        = Utils::get_field_type( $args );
			$target_type = Utils::get_field_type( $target_args );

			// The target must be a field that isn't bound itself (which also rules out the field itself),
			// accept the field type, and not have a binding of that type yet. Field types are unique within a group.
			$valid = $target_args
				&& ! isset( $target_args['field']['bind'] )
				&& $type !== $target_type
				&& in_array( $type, $field_types[ $target_type ]['bindings'] ?? [], true )
				&& ! isset( $groups[ $target ][ $type ] );

			if ( $valid ) {
				$groups[ $target ][ $target_type ] = $target;
				$groups[ $target ][ $type ]        = $key;
			}
		}

		// Every member of a group gets all the other members, keyed by their field type.
		foreach ( $groups as $members ) {
			foreach ( $members as $key ) {
				$others   = array_diff( $members, [ $key ] );
				$bindings = array_map( fn( string $other ): array => Utils::get_binding( $other, $fields[ $other ] ), $others );

				$fields[ $key ]['field']['bindings'] = $bindings;
			}
		}

		return $fields;
	}
}
