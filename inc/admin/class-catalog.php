<?php
/**
 * What the site offers a definition: the registered meta keys, the post types, the taxonomies and the field types.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * What the site offers a definition: the registered meta keys, the post types, the taxonomies and the field types.
 *
 * The meta definition screen needs it to build the form, and the `Validator` to check a definition against the site.
 */
class Catalog {
	use Singleton;

	/**
	 * Gets the meta keys registered by code.
	 *
	 * The label, description, field and column are the ones the registration has itself, not the ones filled in from a
	 * definition. Internal keys (protected meta and the keys core registers) are left out, unless they have a field or a
	 * column.
	 *
	 * @param array $input The input: an optional `object` (all object types by default) and an optional list of
	 *                     `subtypes` (all post types or taxonomies by default).
	 *
	 * @return array The `items` list of registered meta keys.
	 */
	public function get_registered( array $input ): array {
		$object_types = array_filter( [ strval( $input['object'] ?? '' ) ] ) ?: Definitions::OBJECTS;
		$subtypes     = array_map( 'strval', (array) ( $input['subtypes'] ?? [] ) );
		$registry     = Registry::instance();
		$items        = [];

		foreach ( $object_types as $object_type ) {
			$field_types = $this->get_object_field_types( $object_type );

			foreach ( array_merge( [ '' ], $subtypes ?: $this->get_subtypes( $object_type ) ) as $subtype ) {
				foreach ( get_registered_meta_keys( $object_type, $subtype ) as $key => $args ) {
					$key = (string) $key;

					if ( $registry->is_own( $object_type, $subtype, $key ) ) {
						continue;
					}

					$has_field  = Utils::has_field( $args ) && ! $registry->is_filled( $object_type, $key, 'field' );
					$has_column = Utils::has_column( $args ) && ! $registry->is_filled( $object_type, $key, 'column' );
					$is_defined = $has_field || $has_column;

					if ( ! $is_defined && $this->is_internal( $object_type, $key ) ) {
						continue;
					}

					$id             = "{$object_type}|{$key}";
					$items[ $id ] ??= [
						'object'       => $object_type,
						'key'          => $key,
						'type'         => strval( $args['type'] ?? 'string' ),
						'label'        => $this->get_registered_text( $object_type, $key, 'label', $args ),
						'description'  => $this->get_registered_text( $object_type, $key, 'description', $args ),
						'show_in_rest' => ! empty( $args['show_in_rest'] ),
						'field'        => null,
						'column'       => null,
						'subtypes'     => [],
					];

					// Code may register the field and the column for different post types or taxonomies.
					if ( $has_field && ! $items[ $id ]['field'] ) {
						$items[ $id ]['field'] = $this->get_field_definition( $field_types, $args );

						// Whether the block editor can show the field depends on the registration that defines it.
						$items[ $id ]['show_in_rest'] = ! empty( $args['show_in_rest'] );
					}

					if ( $has_column ) {
						$items[ $id ]['column'] ??= $this->get_column_definition( $args );
					}

					// The empty scope, for all post types or taxonomies, comes first and covers the others.
					if ( [ '' ] !== $items[ $id ]['subtypes'] ) {
						$items[ $id ]['subtypes'][] = $subtype;
					}
				}
			}
		}

		ksort( $items );
		return [ 'items' => array_values( $items ) ];
	}

	/**
	 * Checks if a meta key is internal: protected meta or a key that core registers itself.
	 *
	 * Core has no marker for its own registrations, so they are listed by name. The key of the persisted preferences
	 * starts with the table prefix of the site.
	 *
	 * @param string $object_type The object type.
	 * @param string $key         The meta key.
	 *
	 * @return bool True if the key is internal.
	 */
	protected function is_internal( string $object_type, string $key ): bool {
		global $wpdb;

		$core_keys = [ 'footnotes', 'wp_pattern_sync_status', $wpdb->get_blog_prefix() . 'persisted_preferences' ];
		return is_protected_meta( $key, $object_type ) || in_array( $key, $core_keys, true );
	}

	/**
	 * Gets the field types that the screens of an object type support, keyed by the field type name.
	 *
	 * @param string $object_type The object type.
	 *
	 * @return array The field types.
	 */
	protected function get_object_field_types( string $object_type ): array {
		return match ( $object_type ) {
			'post'  => Post_Fields::get_field_types(),
			'term'  => Term_Fields::get_field_types(),
			default => User_Fields::get_field_types(),
		};
	}

	/**
	 * Gets the field of a registration in the shape of the field of a definition.
	 *
	 * Only what the meta definition screen shows: the type and its label, priority, scalar attributes and options. The label is
	 * the one the screens of the object type use, so a type that the screen doesn't offer, like the focal point, has one.
	 *
	 * @param array $field_types The field types of the object type, see `get_object_field_types()`.
	 * @param array $args        The registered meta args, which have a field.
	 *
	 * @return array The field.
	 */
	protected function get_field_definition( array $field_types, array $args ): array {
		$field_type = Utils::get_field_type( $args );
		$attributes = array_filter( (array) ( $args['field']['attributes'] ?? [] ), 'is_scalar' );
		$options    = [];

		foreach ( Utils::get_field_options( $args ) as $option ) {
			$options[] = [
				'value' => (string) $option['value'],
				'label' => (string) $option['label'],
			];
		}

		return [
			'type'       => $field_type,
			'label'      => strval( $field_types[ $field_type ]['name'] ?? $field_type ),
			'priority'   => intval( $args['field']['priority'] ?? 10 ),
			'attributes' => (object) $attributes,
			'options'    => $options,
		];
	}

	/**
	 * Gets the column of a registration in the shape of the column of a definition.
	 *
	 * @param array $args The registered meta args, which have a column.
	 *
	 * @return array The column.
	 */
	protected function get_column_definition( array $args ): array {
		$column = is_array( $args['column'] ) ? $args['column'] : [];

		return [
			'name'       => strval( $column['name'] ?? '' ),
			'position'   => $column['position'] ?? null,
			'hidden'     => ! empty( $column['hidden'] ),
			'sortable'   => ! empty( $column['sortable'] ),
			'searchable' => ! empty( $column['searchable'] ),
		];
	}

	/**
	 * Gets the label or description a registration has itself, not the one filled in from a definition.
	 *
	 * @param string $object_type The object type.
	 * @param string $key         The meta key.
	 * @param string $text        Which text: `label` or `description`.
	 * @param array  $args        The registered meta args.
	 *
	 * @return string The text, empty if the registration has none.
	 */
	protected function get_registered_text( string $object_type, string $key, string $text, array $args ): string {
		$is_own_text = is_string( $args[ $text ] ?? null ) && ! Registry::instance()->is_filled( $object_type, $key, $text );
		return $is_own_text ? $args[ $text ] : '';
	}

	/**
	 * Gets the data the form needs: the field types, the post types and the taxonomies.
	 *
	 * @return array The form data.
	 */
	public function get_form_data(): array {
		$field_types = [];

		foreach ( Field_Types::get_all() as $name => $field_type ) {
			$field_types[] = [
				'name'       => $name,
				'label'      => $field_type['label'],
				'types'      => $field_type['types'],
				'objects'    => $field_type['objects'] ?? Definitions::OBJECTS,
				'options'    => ! empty( $field_type['options'] ),
				'attributes' => (object) ( $field_type['attributes'] ?? [] ),
			];
		}

		// Post types and taxonomies that core uses internally (patterns, navigation menus, media) or that have no
		// block editor are known by name, but not offered for fields.
		$to_choices = function ( array $objects, callable $is_internal ): array {
			$choices = [];

			foreach ( $objects as $name => $item ) {
				$choices[] = [
					'value'    => (string) $name,
					'label'    => $item->labels->name,
					'internal' => $is_internal( $item ),
				];
			}
			return $choices;
		};

		$post_type_is_internal = function ( $type ): bool {
			$has_editor = $type->show_in_rest && post_type_supports( $type->name, 'editor' );
			$is_hidden  = $type->_builtin && ! $type->public;

			return ! $has_editor || $is_hidden;
		};
		$taxonomy_is_internal  = fn( $taxonomy ): bool => $taxonomy->_builtin && ! $taxonomy->public;

		return [
			'field_types' => $field_types,
			'post_types'  => $to_choices( get_post_types( [ 'show_ui' => true ], 'objects' ), $post_type_is_internal ),
			'taxonomies'  => $to_choices( get_taxonomies( [ 'show_ui' => true ], 'objects' ), $taxonomy_is_internal ),
		];
	}

	/**
	 * Gets all post types or taxonomies, which are the subtypes of post and term meta.
	 *
	 * @param string $object_type The object type.
	 *
	 * @return string[] The subtypes.
	 */
	public function get_subtypes( string $object_type ): array {
		return match ( $object_type ) {
			'post'  => array_keys( get_post_types() ),
			'term'  => array_keys( get_taxonomies() ),
			default => [],
		};
	}
}
