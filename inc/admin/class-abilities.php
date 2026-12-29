<?php
/**
 * The abilities the meta definition screen runs through.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The abilities the meta definition screen runs through.
 *
 * Each ability only maps its input to a method of Definitions, Catalog or Settings, with JSON schemas in and out. The
 * meta definition screen runs them through core's REST controller
 * (`/wp-abilities/v1/abilities/peroks-meta-fields-columns/<name>/run`). Needs WordPress 6.9.
 */
class Abilities {
	use Singleton;

	/**
	 * The ability category.
	 *
	 * @var string The category slug.
	 */
	const CATEGORY = 'peroks-meta-fields-columns';

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// An ability needs a registered category.
		add_action( 'wp_abilities_api_categories_init', [ $this, 'register_category' ] );

		// Registers the abilities.
		add_action( 'wp_abilities_api_init', [ $this, 'register_abilities' ] );
	}

	/**
	 * Registers the ability category.
	 *
	 * This is a public hook callback.
	 */
	public function register_category(): void {
		wp_register_ability_category( static::CATEGORY, [
			'label'       => __( 'Peroks Meta Fields and Columns', 'peroks-meta-fields-columns' ),
			'description' => __( 'Define the fields and columns of meta keys.', 'peroks-meta-fields-columns' ),
		] );
	}

	/**
	 * Registers the abilities.
	 *
	 * This is a public hook callback.
	 */
	public function register_abilities(): void {
		$definitions = Definitions::instance();
		$catalog     = Catalog::instance();
		$settings    = Settings::instance();
		$read        = [
			'readonly'   => true,
			'idempotent' => true,
		];

		$abilities = [
			'list-definitions'   => [
				'label'         => __( 'List definitions', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Lists the defined fields and columns in table order.', 'peroks-meta-fields-columns' ),
				'output_schema' => static::get_list_output(),
				'annotations'   => $read,
				'execute'       => fn() => $definitions->get_items(),
			],
			'get-definition'     => [
				'label'         => __( 'Get a definition', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Gets one defined field or column by its ID.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_id_input(),
				'output_schema' => static::get_definition(),
				'annotations'   => $read,
				'execute'       => fn( $input ) => $definitions->get_item( (array) $input ),
			],
			'create-definition'  => [
				'label'         => __( 'Create a definition', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Adds a field and/or a column to a registered meta key, or defines a new meta key.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_definition_input(),
				'output_schema' => static::get_definition(),
				'execute'       => fn( $input ) => $definitions->create_item( (array) $input ),
			],
			'update-definition'  => [
				'label'         => __( 'Update a definition', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Changes a defined field or column.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_definition(),
				'output_schema' => static::get_definition(),
				'annotations'   => [ 'idempotent' => true ],
				'execute'       => fn( $input ) => $definitions->update_item( (array) $input ),
			],
			'delete-definition'  => [
				'label'         => __( 'Delete a definition', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Deletes a defined field or column. Stored meta values are kept.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_id_input(),
				'output_schema' => static::get_id_input(),
				'annotations'   => [
					'destructive' => true,
					'idempotent'  => true,
				],
				'execute'       => fn( $input ) => $definitions->delete_item( (array) $input ),
			],
			'list-registered'    => [
				'label'         => __( 'List registered meta keys', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Lists the meta keys registered by code, for one object type or for all, with the field and column the registration itself defines.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_registered_input(),
				'output_schema' => static::get_registered_output(),
				'annotations'   => $read,
				'execute'       => fn( $input ) => $catalog->get_registered( (array) $input ),
			],
			'get-form-data'      => [
				'label'         => __( 'Get the form data', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Gets the field types, post types and taxonomies the definition form needs.', 'peroks-meta-fields-columns' ),
				'output_schema' => static::get_form_data_output(),
				'annotations'   => $read,
				'execute'       => fn() => $catalog->get_form_data(),
			],
			'export-definitions' => [
				'label'         => __( 'Export the definitions', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Gets all defined fields and columns as an export that can be imported on another site.', 'peroks-meta-fields-columns' ),
				'output_schema' => static::get_export(),
				'annotations'   => $read,
				'execute'       => fn() => $definitions->export_items(),
			],
			'import-definitions' => [
				'label'         => __( 'Import definitions', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Adds the definitions of an export. Definitions with problems are skipped and reported.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_export( true ),
				'output_schema' => static::get_import_output(),
				'execute'       => fn( $input ) => $definitions->import_items( (array) $input ),
			],
			'get-settings'       => [
				'label'         => __( 'Get the settings', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Gets the general settings.', 'peroks-meta-fields-columns' ),
				'output_schema' => static::get_settings(),
				'annotations'   => $read,
				'execute'       => fn() => $settings->get(),
			],
			'update-settings'    => [
				'label'         => __( 'Update the settings', 'peroks-meta-fields-columns' ),
				'description'   => __( 'Changes the general settings. A setting that is left out keeps its value.', 'peroks-meta-fields-columns' ),
				'input_schema'  => static::get_settings(),
				'output_schema' => static::get_settings(),
				'annotations'   => [ 'idempotent' => true ],
				'execute'       => fn( $input ) => $settings->update( (array) $input ),
			],
		];

		foreach ( $abilities as $name => $ability ) {
			$args = [
				'label'               => $ability['label'],
				'description'         => $ability['description'],
				'category'            => static::CATEGORY,
				'output_schema'       => $ability['output_schema'],
				'execute_callback'    => $ability['execute'],
				'permission_callback' => [ $definitions, 'can_manage' ],
				'meta'                => [
					'annotations'  => $ability['annotations'] ?? [],
					'show_in_rest' => true,
					// Opens the ability to AI tools through the MCP Adapter, which hides abilities by default.
					'mcp'          => [ 'public' => true ],
				],
			];

			if ( isset( $ability['input_schema'] ) ) {
				$args['input_schema'] = $ability['input_schema'];
			}

			wp_register_ability( static::CATEGORY . '/' . $name, $args );
		}
	}

	/**
	 * Gets the schema of a definition, as the abilities take it in, without the ID.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_definition_input(): array {
		$scalar = [ 'string', 'number', 'boolean' ];

		return [
			'type'       => 'object',
			'required'   => [ 'object', 'key' ],
			'properties' => [
				'plugin_version' => [
					'type'        => 'string',
					'description' => __( 'The plugin version that saved the definition. The plugin sets it, whatever the input says.', 'peroks-meta-fields-columns' ),
				],
				'object'         => [
					'type' => 'string',
					'enum' => Definitions::OBJECTS,
				],
				'subtypes'       => [
					'type'  => 'array',
					'items' => [ 'type' => 'string' ],
				],
				'key'            => [ 'type' => 'string' ],
				'label'          => [ 'type' => 'string' ],
				'description'    => [ 'type' => 'string' ],
				'meta'           => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'type'         => [
							'type' => 'string',
							'enum' => Definitions::META_TYPES,
						],
						'default'      => [ 'type' => [ 'string', 'number', 'boolean', 'null' ] ],
						'show_in_rest' => [
							'type'        => 'boolean',
							'description' => __( 'Whether the value is available in the REST API. Post meta has it by default, term and user meta do not.', 'peroks-meta-fields-columns' ),
						],
					],
				],
				'field'          => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'type'       => [
							'type' => 'string',
							'enum' => array_keys( Field_Types::get_all() ),
						],
						'priority'   => [ 'type' => 'integer' ],
						'attributes' => [
							'type'                 => 'object',
							'additionalProperties' => [ 'type' => $scalar ],
						],
						'options'    => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'value' => [ 'type' => 'string' ],
									'label' => [ 'type' => 'string' ],
								],
							],
						],
					],
				],
				'column'         => [
					'type'       => [ 'object', 'null' ],
					'properties' => [
						'name'       => [ 'type' => 'string' ],
						'position'   => [ 'type' => [ 'string', 'integer', 'null' ] ],
						'hidden'     => [ 'type' => 'boolean' ],
						'sortable'   => [ 'type' => 'boolean' ],
						'searchable' => [ 'type' => 'boolean' ],
					],
				],
			],
		];
	}

	/**
	 * Gets the schema of a stored definition.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_definition(): array {
		$schema = static::get_definition_input();

		$schema['properties'] = [ 'id' => [ 'type' => 'string' ] ] + $schema['properties'];
		$schema['required']   = [ 'id', 'object', 'key' ];

		return $schema;
	}

	/**
	 * Gets the schema of an ID.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_id_input(): array {
		return [
			'type'       => 'object',
			'required'   => [ 'id' ],
			'properties' => [ 'id' => [ 'type' => 'string' ] ],
		];
	}

	/**
	 * Gets the schema of a list of definitions.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_list_output(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'items' => [
					'type'  => 'array',
					'items' => static::get_definition(),
				],
			],
		];
	}

	/**
	 * Gets the schema of the input for the list of registered meta keys.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_registered_input(): array {
		return [
			'type'       => 'object',
			'default'    => [],
			'properties' => [
				'object'   => [
					'type' => 'string',
					'enum' => Definitions::OBJECTS,
				],
				'subtypes' => [
					'type'  => 'array',
					'items' => [ 'type' => 'string' ],
				],
			],
		];
	}

	/**
	 * Gets the schema of the list of registered meta keys.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_registered_output(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'items' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'object'       => [ 'type' => 'string' ],
							'key'          => [ 'type' => 'string' ],
							'type'         => [ 'type' => 'string' ],
							'label'        => [ 'type' => 'string' ],
							'description'  => [ 'type' => 'string' ],
							'show_in_rest' => [ 'type' => 'boolean' ],
							'field'        => [
								'type'        => [ 'object', 'null' ],
								'description' => __( 'The field the registration defines itself, null for none.', 'peroks-meta-fields-columns' ),
								'properties'  => [
									'type'       => [ 'type' => 'string' ],
									'label'      => [ 'type' => 'string' ],
									'priority'   => [ 'type' => 'integer' ],
									'attributes' => [ 'type' => 'object' ],
									'options'    => [
										'type'  => 'array',
										'items' => [
											'type'       => 'object',
											'properties' => [
												'value' => [ 'type' => 'string' ],
												'label' => [ 'type' => 'string' ],
											],
										],
									],
								],
							],
							'column'       => [
								'type'        => [ 'object', 'null' ],
								'description' => __( 'The column the registration defines itself, null for none.', 'peroks-meta-fields-columns' ),
								'properties'  => [
									'name'       => [ 'type' => 'string' ],
									'position'   => [ 'type' => [ 'string', 'integer', 'null' ] ],
									'hidden'     => [ 'type' => 'boolean' ],
									'sortable'   => [ 'type' => 'boolean' ],
									'searchable' => [ 'type' => 'boolean' ],
								],
							],
							'subtypes'     => [
								'type'  => 'array',
								'items' => [ 'type' => 'string' ],
							],
						],
					],
				],
			],
		];
	}

	/**
	 * Gets the schema of the data the form needs: the field types, the post types and the taxonomies.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_form_data_output(): array {
		$choices = [
			'type'  => 'array',
			'items' => [
				'type'       => 'object',
				'properties' => [
					'value'    => [ 'type' => 'string' ],
					'label'    => [ 'type' => 'string' ],
					'internal' => [ 'type' => 'boolean' ],
				],
			],
		];

		return [
			'type'       => 'object',
			'properties' => [
				'field_types' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'name'       => [ 'type' => 'string' ],
							'label'      => [ 'type' => 'string' ],
							'types'      => [
								'type'  => 'array',
								'items' => [ 'type' => 'string' ],
							],
							'objects'    => [
								'type'  => 'array',
								'items' => [ 'type' => 'string' ],
							],
							'options'    => [ 'type' => 'boolean' ],
							'attributes' => [
								'type'                 => 'object',
								'additionalProperties' => [ 'type' => 'string' ],
							],
						],
					],
				],
				'post_types'  => $choices,
				'taxonomies'  => $choices,
			],
		];
	}

	/**
	 * Gets the schema of the settings.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_settings(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'uninstall' => [
					'type'        => 'boolean',
					'description' => __( 'Whether the definitions and settings are deleted when the plugin is deleted.', 'peroks-meta-fields-columns' ),
				],
			],
		];
	}

	/**
	 * Gets the schema of an export of the definitions. The input of an import has the same shape.
	 *
	 * An imported definition is validated one by one when it is created, so that one with problems is skipped
	 * instead of refusing the whole import. A file that is no export is refused by the import itself.
	 *
	 * @param bool $is_import Whether the schema is for the input of an import.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_export( bool $is_import = false ): array {
		return [
			'type'       => 'object',
			'properties' => [
				'format'         => [ 'type' => 'string' ],
				'format_version' => [ 'type' => 'integer' ],
				'plugin_version' => [
					'type'        => 'string',
					'description' => __( 'The version of the plugin that made the export. It is only information.', 'peroks-meta-fields-columns' ),
				],
				'definitions'    => [
					'type'  => 'array',
					'items' => $is_import ? [ 'type' => 'object' ] : static::get_definition_input(),
				],
			],
		];
	}

	/**
	 * Gets the schema of the result of an import.
	 *
	 * @return array The JSON schema.
	 */
	protected static function get_import_output(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'created' => [ 'type' => 'integer' ],
				'skipped' => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'object'  => [ 'type' => 'string' ],
							'key'     => [ 'type' => 'string' ],
							'message' => [ 'type' => 'string' ],
						],
					],
				],
			],
		];
	}
}
