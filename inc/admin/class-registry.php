<?php
/**
 * Adds the fields and columns of the definitions to registered meta, and registers new meta.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the fields and columns of the definitions to registered meta, and registers new meta.
 *
 * It runs on every request, not only in the admin, since meta must be registered everywhere.
 */
class Registry {
	use Singleton;

	/**
	 * The meta registered by this plugin, keyed by "object|subtype|key", so it isn't taken for meta registered by code.
	 *
	 * @var array<string, bool>
	 */
	protected array $own = [];

	/**
	 * The parts ("object|key|label", "object|key|description", "object|key|field" or "object|key|column") that this
	 * plugin filled in for a registration.
	 *
	 * @var array<string, bool>
	 */
	protected array $filled = [];

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// Without definitions there is nothing to add to a registration and no meta to register.
		if ( Definitions::instance()->get_all() ) {
			// Adds the field and column to the args of a meta key when it is registered, by code or by this plugin.
			// Runs before the plugin's allow list (priority 10, it replaces core's, see Setup), so the args are kept.
			add_filter( 'register_meta_args', [ $this, 'filter_meta_args' ], 5, 4 );

			// Registers new meta after the post types and taxonomies (priority 10) and after meta registered by code,
			// which is usually on init at priority 10 or 20 and wins over a definition of the same key.
			add_action( 'init', [ $this, 'register_definitions' ], 25 );
		}
	}

	/**
	 * Adds the field and column of a definition to the args of a meta registration.
	 *
	 * Code wins: the field, column, label and description of the definition only fill in what the registration leaves
	 * out.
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
		$definition = Definitions::instance()->find( $object_type, strval( $args['object_subtype'] ?? '' ), $meta_key );

		if ( is_null( $definition ) ) {
			return $args;
		}

		if ( $definition['field'] && ! Utils::has_field( $args ) ) {
			$args['field'] = Field_Types::get_field_args( $definition );

			$this->filled[ "{$object_type}|{$meta_key}|field" ] = true;
		}

		if ( $definition['column'] && ! Utils::has_column( $args ) ) {
			$args['column'] = array_filter( $definition['column'], fn( mixed $value ): bool => ! is_null( $value ) && '' !== $value );

			$this->filled[ "{$object_type}|{$meta_key}|column" ] = true;
		}

		// The label and description of the definition only fill in what the registration leaves empty.
		foreach ( [ 'label', 'description' ] as $text ) {
			if ( empty( $args[ $text ] ) ) {
				$args[ $text ] = $definition[ $text ];

				// Remember it, so the meta definition screen can tell the text of the registration from this one.
				$this->filled[ "{$object_type}|{$meta_key}|{$text}" ] = ! empty( $definition[ $text ] );
			}
		}

		return $args;
	}

	/**
	 * Registers the meta keys of the definitions that define a new meta key.
	 *
	 * This is a public hook callback.
	 */
	public function register_definitions(): void {
		foreach ( Definitions::instance()->get_all() as $definition ) {
			if ( $definition['meta'] ) {
				$this->register_definition( $definition );
			}
		}
	}

	/**
	 * Checks if a meta key is registered by code, and not by this plugin.
	 *
	 * @param string $object_type The object type.
	 * @param string $subtype     The post type or taxonomy, an empty string for all.
	 * @param string $key         The meta key.
	 *
	 * @return bool True if the key is registered by code for the subtype or for all subtypes.
	 */
	public function is_registered_by_code( string $object_type, string $subtype, string $key ): bool {
		foreach ( array_unique( [ '', $subtype ] ) as $scope ) {
			if ( registered_meta_key_exists( $object_type, $key, $scope ) && ! $this->is_own( $object_type, $scope, $key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Checks if a meta key was registered by this plugin.
	 *
	 * @param string $object_type The object type.
	 * @param string $subtype     The post type or taxonomy, an empty string for all.
	 * @param string $key         The meta key.
	 *
	 * @return bool True if this plugin registered the key.
	 */
	public function is_own( string $object_type, string $subtype, string $key ): bool {
		return ! empty( $this->own[ "{$object_type}|{$subtype}|{$key}" ] );
	}

	/**
	 * Checks if a part of a registered meta key comes from a definition, not from the registration.
	 *
	 * @param string $object_type The object type.
	 * @param string $key         The meta key.
	 * @param string $part        Which part: `label`, `description`, `field` or `column`.
	 *
	 * @return bool True if this plugin filled in the part.
	 */
	public function is_filled( string $object_type, string $key, string $part ): bool {
		return ! empty( $this->filled[ "{$object_type}|{$key}|{$part}" ] );
	}

	/**
	 * Gets the auth callback for an object type: the user core asks about must be allowed to edit the object.
	 *
	 * A definition only holds data, so the callback of its meta key is never supplied by it.
	 *
	 * @param string $object_type The object type: post, term or user.
	 *
	 * @return callable The auth callback.
	 */
	protected static function get_auth_callback( string $object_type ): callable {
		$capability = "edit_{$object_type}";

		return fn( bool $allowed, string $meta_key, int $object_id, int $user_id ): bool =>
			$allowed && user_can( $user_id, $capability, $object_id );
	}

	/**
	 * Registers the meta key of one definition for its subtypes, unless code already registered it.
	 *
	 * @param array $definition The definition.
	 */
	protected function register_definition( array $definition ): void {
		$object_type = $definition['object'];
		$key         = $definition['key'];
		$meta        = $definition['meta'];

		// A definition stored before the setting existed has none: post meta is in the REST API by default.
		$show_in_rest = $meta['show_in_rest'] ?? 'post' === $object_type;

		$args = [
			'type'          => $meta['type'],
			'label'         => $definition['label'],
			'description'   => $definition['description'],
			'single'        => true,
			'show_in_rest'  => $show_in_rest,
			'auth_callback' => static::get_auth_callback( $object_type ),
		];

		// A key with a field gets its sanitize callback and REST schema from Sanitizer.
		// A column-only key gets them here.
		if ( ! $definition['field'] ) {
			$schema      = Field_Types::get_schema( $meta, null );
			$schema_args = [
				'type'         => $meta['type'],
				'show_in_rest' => [ 'schema' => $schema ],
			];

			$args['show_in_rest']      = $show_in_rest ? [ 'schema' => $schema ] : false;
			$args['sanitize_callback'] = fn( mixed $value ): mixed => Sanitizer::sanitize( $value, $schema_args );
		}

		if ( ! is_null( $meta['default'] ) ) {
			$args['default'] = $meta['default'];
		}

		foreach ( $definition['subtypes'] ?: [ '' ] as $subtype ) {
			if ( ! $this->is_registered_by_code( $object_type, $subtype, $key ) ) {
				register_meta( $object_type, $key, [ 'object_subtype' => $subtype ] + $args );
				$this->own[ "{$object_type}|{$subtype}|{$key}" ] = true;
			}
		}
	}
}
