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
	protected function can_edit_field( string $key, array $args, int $object_id = 0 ): bool {
		if ( static::has_field_type( $args ) ) {
			// Without an object ID, as in Post_Fields::init(), there is nothing to check the capability against.
			return empty( $object_id ) || current_user_can( 'edit_' . static::OBJECT_TYPE . '_meta', $object_id, $key );
		}

		return false;
	}

	/**
	 * Gets the fields the current user can edit on an object.
	 *
	 * @param int $object_id The ID of the post, term or user being edited, or 0 if it has none yet.
	 *
	 * @return array The editable fields.
	 */
	protected function get_editable_fields( int $object_id ): array {
		$is_field = fn( array $args, int|string $key ): bool => $this->can_edit_field( (string) $key, $args, $object_id );
		return array_filter( $this->fields, $is_field, ARRAY_FILTER_USE_BOTH );
	}

	/**
	 * Verifies the nonce and reads the submitted values of the fields, nothing is stored.
	 *
	 * The capability to edit the user or term has already been checked when this function is called, see
	 * Term_Fields::store_values() and User_Fields::store_values(). Here, the nonce of core's form is verified before
	 * anything is read, and only the fields whose meta key the current user can edit are read.
	 *
	 * An unticked checkbox, toggle or multibox isn't submitted, and is false or empty. Any other field that isn't
	 * submitted is left out.
	 *
	 * @param int    $object_id    The ID of the user or term being saved.
	 * @param string $subtype      The object subtype, i.e. the taxonomy, or an empty string for none.
	 * @param string $nonce_action The nonce action of core's form.
	 * @param string $nonce_name   The request name of the nonce.
	 *
	 * @return array The sanitized values, keyed by meta key.
	 */
	protected function read_submitted_values( int $object_id, string $subtype, string $nonce_action, string $nonce_name = '_wpnonce' ): array {
		// We only read and sanitize values here. Nothing is stored.
		// User capability: already checked in Term_Fields::store_values() and User_Fields::store_values().
		// Nonce: terminates the request unless it carries the core nonce.
		check_admin_referer( $nonce_action, $nonce_name );
		$object_type = static::OBJECT_TYPE;

		// Meta capability: we only read the fields the current user can edit, checked per meta key.
		$fields = $this->get_editable_fields( $object_id );
		$values = [];

		foreach ( $fields as $key => $args ) {
			$field_type   = Utils::get_field_type( $args );
			$has_callback = has_filter( "sanitize_{$object_type}_meta_{$key}" );
			$has_callback = $has_callback || has_filter( "sanitize_{$object_type}_meta_{$key}_for_{$subtype}" );

			if ( $has_callback && isset( $_POST[ $key ] ) ) {
				// A meta key with its own sanitize_callback is only checked for valid UTF-8 here. Core runs the callback
				// when the value is stored with add_metadata() or update_metadata(). map_deep() checks each item of an array.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$values[ $key ] = map_deep( wp_unslash( $_POST[ $key ] ), 'wp_check_invalid_utf8' );
				continue;
			}

			if ( 'multibox' === $field_type ) {
				// A multibox submits an array, or nothing when no box is ticked. map_deep() sanitizes each item.
				$values[ $key ] = map_deep( wp_unslash( $_POST[ $key ] ?? [] ), 'sanitize_text_field' );
				continue;
			}

			if ( in_array( $field_type, [ 'checkbox', 'toggle' ], true ) && empty( $_POST[ $key ] ) ) {
				// An unticked checkbox or toggle isn't submitted.
				$values[ $key ] = false;
				continue;
			}

			if ( ! isset( $_POST[ $key ] ) ) {
				// Any other field that isn't submitted is left out.
				continue;
			}

			if ( 'richtext' === $field_type && current_user_can( 'unfiltered_html' ) ) {
				// Rich text from a user with the unfiltered_html capability is preserved, like post content.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$values[ $key ] = wp_check_invalid_utf8( (string) wp_unslash( $_POST[ $key ] ) );
				continue;
			}

			// Every other value is sanitized by its field type. The default is for custom field types. A hand-made request
			// can send an array to any field, so the value of a built-in type is cast to a string.
			$values[ $key ] = match ( $field_type ) {
				'checkbox'         => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'color'            => Convert::to_color( sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ) ),
				'color-palette'    => sanitize_html_class( (string) wp_unslash( $_POST[ $key ] ) ),
				'date'             => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'datetime'         => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'dropdown'         => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'email'            => sanitize_email( (string) wp_unslash( $_POST[ $key ] ) ),
				'focalpoint'       => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'gradient-palette' => sanitize_html_class( (string) wp_unslash( $_POST[ $key ] ) ),
				'list'             => sanitize_textarea_field( (string) wp_unslash( $_POST[ $key ] ) ),
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Convert::to_media().
				'media'            => Convert::to_media( (string) wp_unslash( $_POST[ $key ] ) ),
				'number'           => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Preserved, like core's user password.
				'password'         => wp_check_invalid_utf8( (string) wp_unslash( $_POST[ $key ] ) ),
				'post-picker'      => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'post-selector'    => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'radio'            => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'richtext'         => wp_kses_post( (string) wp_unslash( $_POST[ $key ] ) ),
				'tel'              => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'text'             => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'textarea'         => sanitize_textarea_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'time'             => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'toggle'           => sanitize_text_field( (string) wp_unslash( $_POST[ $key ] ) ),
				'url'              => esc_url_raw( (string) wp_unslash( $_POST[ $key ] ) ),
				default            => map_deep( wp_unslash( $_POST[ $key ] ), 'sanitize_textarea_field' ),
			};
		}

		return $values;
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
