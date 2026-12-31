<?php
/**
 * The definitions of fields and columns: storage and lookup.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * The definitions of fields and columns: storage, lookup, export and import.
 *
 * A definition adds a field and/or a column to a meta key, either one that is already registered by code (`meta` is
 * null) or one that is defined here (`meta` holds the type and default). All operations are plain methods taking and
 * returning arrays, so the abilities only map their input to them. The `Validator` checks a definition, and the `Catalog`
 * knows what the site offers: registered meta keys, post types and field types.
 *
 * Each definition stores the version of the plugin that saved it (`plugin_version`), so that later versions can tell the
 * shape of an older one, see `upgrade()`. The plugin sets it, whatever the input says.
 */
class Definitions {
	use Singleton;

	/**
	 * The option holding the definitions.
	 *
	 * @var string The option name.
	 */
	const OPTION = 'peroks_meta_fields_columns_definitions';

	/**
	 * The object types that can have fields and columns.
	 *
	 * @var string[] The object types.
	 */
	const OBJECTS = [ 'post', 'term', 'user' ];

	/**
	 * The meta types a new meta key can have.
	 *
	 * @var string[] The meta types.
	 */
	const META_TYPES = [ 'string', 'integer', 'number', 'boolean', 'array' ];

	/**
	 * The format name of an export, which an import checks together with the format version.
	 *
	 * @var string
	 */
	const EXPORT_FORMAT = 'peroks-meta-fields-columns';

	/**
	 * The version of the export format. It only changes when the layout of the export file changes, and an import
	 * accepts this and all older versions.
	 *
	 * @var int
	 */
	const EXPORT_FORMAT_VERSION = 1;

	/**
	 * The stored definitions as the option holds them, so that a request upgrades them once.
	 *
	 * @var mixed
	 */
	protected mixed $stored = null;

	/**
	 * The upgraded definitions.
	 *
	 * @var array[]
	 */
	protected array $upgraded = [];

	/**
	 * Gets the capability needed to manage the definitions.
	 *
	 * @return string The capability, `manage_options` by default.
	 */
	public static function get_capability(): string {
		return (string) apply_filters( 'peroks_meta_fields_columns/capability', 'manage_options' );
	}

	/**
	 * Checks if the current user can manage the definitions. It is the permission of every ability.
	 *
	 * @return bool True if the user can manage the definitions.
	 */
	public function can_manage(): bool {
		return current_user_can( static::get_capability() );
	}

	/**
	 * Gets all definitions in table order, upgraded to the current shape.
	 *
	 * Registering meta reads them on every request, so a definition that an older version stored must never be able to
	 * break it. They are stored as upgraded the next time any definition is saved.
	 *
	 * @return array[] The definitions.
	 */
	public function get_all(): array {
		$stored = get_option( static::OPTION, [] );

		// The same option value is upgraded once: it is the same array as long as the option doesn't change.
		if ( $stored !== $this->stored ) {
			$this->stored   = $stored;
			$this->upgraded = array_map( [ $this, 'upgrade' ], array_values( array_filter( (array) $stored, 'is_array' ) ) );
		}

		return $this->upgraded;
	}

	/**
	 * Upgrades a definition that was stored or exported by an older version of the plugin to the current shape.
	 *
	 * Add a step for each change of the shape, oldest first, and ask `plugin_version` which ones the definition needs.
	 *
	 * @param array $definition A stored or exported definition.
	 *
	 * @return array The definition in the current shape, with every key.
	 */
	public function upgrade( array $definition ): array {
		$definition += [
			'id'             => '',
			'plugin_version' => '',
			'object'         => '',
			'subtypes'       => [],
			'key'            => '',
			'label'          => '',
			'description'    => '',
			'meta'           => null,
			'field'          => null,
			'column'         => null,
		];

		if ( is_array( $definition['field'] ) ) {
			$definition['field'] += [
				'type'       => '',
				'priority'   => 10,
				'attributes' => [],
				'options'    => [],
			];
		}

		if ( is_array( $definition['column'] ) ) {
			$definition['column'] += [
				'name'       => '',
				'position'   => null,
				'hidden'     => false,
				'sortable'   => false,
				'searchable' => false,
			];
		}

		return $definition;
	}

	/**
	 * Finds the definition for a meta registration.
	 *
	 * A definition without subtypes matches a registration for any subtype, and a registration for all subtypes
	 * (an empty subtype) matches any definition of the key.
	 *
	 * @param string $object_type The object type.
	 * @param string $subtype     The post type or taxonomy of the registration, an empty string for all.
	 * @param string $key         The meta key.
	 *
	 * @return array|null The definition or null if there is none.
	 */
	public function find( string $object_type, string $subtype, string $key ): array|null {
		foreach ( $this->get_all() as $definition ) {
			$is_match = $definition['object'] === $object_type && $definition['key'] === $key;
			$in_scope = ! $definition['subtypes'] || '' === $subtype || in_array( $subtype, $definition['subtypes'], true );

			if ( $is_match && $in_scope ) {
				return $definition;
			}
		}
		return null;
	}

	/**
	 * Gets the definitions for the list screen.
	 *
	 * @return array The `items` list of definitions.
	 */
	public function get_items(): array {
		return [ 'items' => array_map( [ $this, 'to_output' ], $this->get_all() ) ];
	}

	/**
	 * Gets one definition.
	 *
	 * @param array $input The input: `id`.
	 *
	 * @return array|WP_Error The definition or an error if it doesn't exist.
	 */
	public function get_item( array $input ): array|WP_Error {
		$definition = $this->find_by_id( strval( $input['id'] ?? '' ) );

		if ( is_null( $definition ) ) {
			return $this->not_found();
		}
		return $this->to_output( $definition );
	}

	/**
	 * Creates a definition.
	 *
	 * @param array $input The definition without an ID.
	 *
	 * @return array|WP_Error The new definition or an error describing what is wrong.
	 */
	public function create_item( array $input ): array|WP_Error {
		$id         = strtolower( wp_generate_password( 8, false ) );
		$definition = Validator::instance()->normalize( $input, $id, $this->get_all() );

		if ( is_wp_error( $definition ) ) {
			return $definition;
		}

		$items   = $this->get_all();
		$items[] = $definition;
		update_option( static::OPTION, $items, true );

		return $this->to_output( $definition );
	}

	/**
	 * Gets all definitions for an export: without IDs, which an import generates.
	 *
	 * @return array The export document: `format`, `format_version`, the `plugin_version` that made it and `definitions`.
	 */
	public function export_items(): array {
		$items = [];

		foreach ( $this->get_all() as $definition ) {
			unset( $definition['id'] );
			$items[] = $this->to_output( $definition );
		}

		return [
			'format'         => static::EXPORT_FORMAT,
			'format_version' => static::EXPORT_FORMAT_VERSION,
			'plugin_version' => Plugin::version(),
			'definitions'    => $items,
		];
	}

	/**
	 * Imports the definitions of an export, one by one through the same validation as the form.
	 *
	 * An export of this format version or an older one is accepted, and its definitions are upgraded first. One with
	 * problems (a key registered by code, a duplicate, a post type that doesn't exist) is skipped and reported, the
	 * others are imported.
	 *
	 * @param array $input The export document: `format`, `format_version` and `definitions`.
	 *
	 * @return array|WP_Error The number of `created` definitions and the `skipped` ones with their `message`.
	 */
	public function import_items( array $input ): array|WP_Error {
		$format_version = absint( $input['format_version'] ?? 0 );

		if ( static::EXPORT_FORMAT !== ( $input['format'] ?? '' ) || $format_version < 1 ) {
			$message = __( 'This is not an export from Peroks Meta Fields and Columns.', 'peroks-meta-fields-columns' );
			return new WP_Error( 'peroks_meta_fields_columns_import', $message, [ 'status' => 400 ] );
		}

		if ( $format_version > static::EXPORT_FORMAT_VERSION ) {
			$message = __( 'This export is from a newer version of Peroks Meta Fields and Columns. Update the plugin to import it.', 'peroks-meta-fields-columns' );
			return new WP_Error( 'peroks_meta_fields_columns_import', $message, [ 'status' => 400 ] );
		}

		$created = 0;
		$skipped = [];

		foreach ( (array) ( $input['definitions'] ?? [] ) as $item ) {
			$item   = $this->upgrade( (array) $item );
			$result = $this->create_item( $item );

			if ( is_wp_error( $result ) ) {
				$skipped[] = [
					'object'  => (string) $item['object'],
					'key'     => (string) $item['key'],
					'message' => $result->get_error_message(),
				];
			} else {
				$created++;
			}
		}

		return [
			'created' => $created,
			'skipped' => $skipped,
		];
	}

	/**
	 * Updates a definition.
	 *
	 * @param array $input The definition with its ID.
	 *
	 * @return array|WP_Error The updated definition or an error describing what is wrong.
	 */
	public function update_item( array $input ): array|WP_Error {
		$id     = strval( $input['id'] ?? '' );
		$stored = $this->find_by_id( $id );

		if ( is_null( $stored ) ) {
			return $this->not_found();
		}

		// The object type, the meta key and whether the meta key is new are chosen when the definition is created.
		$object_type = strval( $input['object'] ?? '' );
		$key         = trim( strval( $input['key'] ?? '' ) );
		$is_new_meta = is_array( $input['meta'] ?? null );
		$was_new     = is_array( $stored['meta'] );
		$is_fixed    = $object_type === $stored['object'] && $key === $stored['key'] && $is_new_meta === $was_new;

		if ( ! $is_fixed ) {
			$message = __( 'The object type and the meta key cannot be changed after the definition is created.', 'peroks-meta-fields-columns' );
			return new WP_Error( 'peroks_meta_fields_columns_fixed', $message, [ 'status' => 400 ] );
		}

		$definition = Validator::instance()->normalize( $input, $id, $this->get_all() );

		if ( is_wp_error( $definition ) ) {
			return $definition;
		}

		$replace = fn( array $item ): array => $item['id'] === $id ? $definition : $item;
		update_option( static::OPTION, array_map( $replace, $this->get_all() ), true );

		return $this->to_output( $definition );
	}

	/**
	 * Deletes a definition. The meta values stored with the key are left alone.
	 *
	 * @param array $input The input: `id`.
	 *
	 * @return array|WP_Error The deleted ID or an error if the definition doesn't exist.
	 */
	public function delete_item( array $input ): array|WP_Error {
		$id = strval( $input['id'] ?? '' );

		if ( is_null( $this->find_by_id( $id ) ) ) {
			return $this->not_found();
		}

		$keep = fn( array $item ): bool => $item['id'] !== $id;
		update_option( static::OPTION, array_values( array_filter( $this->get_all(), $keep ) ), true );

		return [ 'id' => $id ];
	}

	/**
	 * Finds a stored definition by its ID.
	 *
	 * @param string $id The ID.
	 *
	 * @return array|null The definition or null.
	 */
	protected function find_by_id( string $id ): array|null {
		foreach ( $this->get_all() as $definition ) {
			if ( $definition['id'] === $id ) {
				return $definition;
			}
		}
		return null;
	}

	/**
	 * Creates the error for a definition that doesn't exist.
	 *
	 * @return WP_Error The error.
	 */
	protected function not_found(): WP_Error {
		$message = __( 'The definition does not exist.', 'peroks-meta-fields-columns' );
		return new WP_Error( 'peroks_meta_fields_columns_not_found', $message, [ 'status' => 404 ] );
	}

	/**
	 * Prepares a stored definition for output: empty lists that must be objects in JSON become objects.
	 *
	 * @param array $definition The stored definition.
	 *
	 * @return array The definition.
	 */
	protected function to_output( array $definition ): array {
		if ( $definition['field'] ) {
			$definition['field']['attributes'] = (object) $definition['field']['attributes'];
		}
		return $definition;
	}
}
