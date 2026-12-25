<?php
/**
 * Handle post meta fields and columns.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Meta_Query;
use WP_Query;
use WP_Screen;

defined( 'ABSPATH' ) || exit;

/**
 * Handle post meta fields and columns.
 */
class Post_Fields extends Base_Sections {

	/**
	 * The post meta object type.
	 */
	const OBJECT_TYPE = 'post';

	/**
	 * The current screen object.
	 *
	 * @var WP_Screen The current screen.
	 */
	public WP_Screen $screen;

	/**
	 * An array of registered post meta columns.
	 *
	 * @var array An associative array of post meta key/args.
	 */
	public array $columns = [];

	/**
	 * Constructor.
	 */
	protected function __construct() {
		parent::__construct();

		// Trigger the 'current_screen' action when quick editing a post via AJAX.
		add_action( 'admin_init', [ $this, 'set_ajax_screen' ] );

		// Initialize the post meta fields and columns on the current screen.
		add_action( 'current_screen', [ $this, 'init' ], 5 );
	}

	/**
	 * Triggers the 'current_screen' action when quick editing a post via AJAX.
	 *
	 * Core doesn't set a screen in this AJAX request, which renders the post's list table row and needs the columns.
	 */
	public function set_ajax_screen(): void {
		if ( wp_doing_ajax() ) {
			// The screen ID the request's list table uses, see wp_ajax_inline_save().
			// sanitize_key() sanitizes the values on its own. The filter_input() filter is only for static checks.
			$screen = match ( sanitize_key( (string) filter_input( INPUT_POST, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ) ) {
				'inline-save' => sanitize_key( (string) filter_input( INPUT_POST, 'screen', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ),
				default       => '',
			};

			if ( $screen ) {
				WP_Screen::get( $screen )->set_current_screen();
			}
		}
	}

	/**
	 * Gets the supported post meta field types.
	 *
	 * There are no backend render callbacks for post meta fields as they are
	 * rendered in the block editor post panel on the frontend. You can use the
	 * frontend 'peroksMetaFieldsColumns.editor.RenderField' filter to override default
	 * rendering or add your own custom field types.
	 *
	 * Custom field types must also be added on the backend using the
	 * 'peroks_meta_fields_columns/post/field_types' filter. A field type's optional
	 * 'enqueue_control' callback enqueues its scripts and styles, i.e. the script
	 * adding its filter, for each field on the screen.
	 *
	 * A field type can be bound to fields of other types, i.e. a media field
	 * and its focal point. The 'bindings' property lists the field types it can
	 * be bound to, i.e. [ 'focalpoint' ]. Either field declares the binding
	 * with its 'bind' property. Both fields are rendered, and each field type
	 * decides how it works with the other, i.e. by leaving out a part of its
	 * control that the other field already displays.
	 *
	 * @see https://github.com/WordPress/gutenberg/tree/trunk/packages/hooks
	 *
	 * @return array The supported post meta field types keyed by type.
	 */
	public static function get_field_types(): array {
		return apply_filters( 'peroks_meta_fields_columns/post/field_types', [
			'text'             => [
				'name'            => __( 'Text', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'tel'              => [
				'name'            => __( 'Phone', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'email'            => [
				'name'            => __( 'Email', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'url'              => [
				'name'            => __( 'URL', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'password'         => [
				'name'            => __( 'Password', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'number'           => [
				'name'            => __( 'Number', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'color'            => [
				'name'            => __( 'Color picker', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'color-palette'    => [
				'name'            => __( 'Color palette', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'gradient-palette' => [
				'name'            => __( 'Gradient palette', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'datetime'         => [
				'name'            => __( 'Date and time', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'date'             => [
				'name'            => __( 'Date', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'time'             => [
				'name'            => __( 'Time', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'toggle'           => [
				'name'            => __( 'Toggle', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'checkbox'         => [
				'name'            => __( 'Checkbox', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'multibox'         => [
				'name'            => __( 'Multibox', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'radio'            => [
				'name'            => __( 'Radio buttons', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'dropdown'         => [
				'name'            => __( 'Dropdown', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'post-picker'      => [
				'name'            => __( 'Post picker', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'post-selector'    => [
				'name'            => __( 'Post selector', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'textarea'         => [
				'name'            => __( 'Textarea', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'list'             => [
				'name'            => __( 'List', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
			],
			'media'            => [
				'name'            => __( 'Media', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
				'bindings'        => [ 'focalpoint' ],
			],
			'focalpoint'       => [
				'name'            => __( 'Focal point', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'enqueue_field' ],
				'bindings'        => [ 'media' ],
			],
		] );
	}

	/**
	 * Checks if registered post meta is a field the current user can edit.
	 *
	 * The block editor saves post meta through the REST API, so a field also needs show_in_rest.
	 *
	 * @param string $key       The meta key.
	 * @param array  $args      The meta args.
	 * @param int    $object_id The ID of the edited post, 0 if it isn't known (yet), which skips the capability check.
	 *
	 * @return bool True if the meta is a field the user can edit, false otherwise.
	 */
	protected static function can_edit_field( string $key, array $args, int $object_id = 0 ): bool {
		return ! empty( $args['show_in_rest'] ) && parent::can_edit_field( $key, $args, $object_id );
	}

	/**
	 * Initialize post meta fields.
	 *
	 * @param WP_Screen $screen The current screen.
	 */
	public function init( WP_Screen $screen ): void {
		// Only proceed on post-related screens.
		if ( ! in_array( $screen->base, [ 'edit', 'post' ], true ) ) {
			return;
		}

		$meta_keys = array_merge(
			get_registered_meta_keys( static::OBJECT_TYPE ),
			get_registered_meta_keys( static::OBJECT_TYPE, $screen->post_type ),
		);

		if ( empty( $meta_keys ) ) {
			return;
		}

		// A new post has no ID at this point: init_fields() checks the capability on the edited post.
		$is_field = fn( array $args, int|string $key ): bool => static::can_edit_field( (string) $key, $args );

		$this->screen  = $screen;
		$this->fields  = array_filter( $meta_keys, $is_field, ARRAY_FILTER_USE_BOTH );
		$this->columns = array_filter( $meta_keys, [ Utils::class, 'has_column' ] );

		// Sort fields by priority.
		uasort( $this->fields, function ( array $a, array $b ): int {
			return ( $a['field']['priority'] ?? 10 ) <=> ( $b['field']['priority'] ?? 10 );
		} );

		if ( 'post' === $screen->base && $this->fields ) {
			add_action( 'current_screen', [ $this, 'init_fields' ] );
		}

		if ( 'edit' === $screen->base ) {
			add_action( 'current_screen', [ $this, 'init_columns' ] );
			add_action( 'current_screen', [ $this, 'init_hidden_columns' ] );
			add_action( 'current_screen', [ $this, 'init_sortable_columns' ] );
			add_action( 'current_screen', [ $this, 'init_searchable_columns' ] );
		}
	}

	/**
	 * Initialize an array of post meta fields.
	 */
	public function init_fields(): void {
		// Enqueue post panel assets with sections and fields.
		add_action( 'enqueue_block_editor_assets', function (): void {
			$handle = $this->enqueue_assets();

			if ( empty( $handle ) ) {
				return;
			}

			$allowed_keys = [ 'type', 'label', 'description', 'single', 'field' ];
			$allowed_keys = array_fill_keys( $allowed_keys, null );

			// Work on a local copy to avoid mutating shared singleton state, with the fields the user can edit
			// in this post. The bindings are resolved for what is left.
			$post_id  = (int) get_the_ID();
			$is_field = fn( array $args, int|string $key ): bool => static::can_edit_field( (string) $key, $args, $post_id );
			$fields   = static::resolve_bindings( array_filter( $this->fields, $is_field, ARRAY_FILTER_USE_BOTH ) );

			// Normalize each field's args for the client: filter allowed keys, rename attributes, resolve options.
			array_walk( $fields, function ( &$args, int|string $meta_key ) use ( $allowed_keys ) {
				$meta_key   = (string) $meta_key; // A numeric meta key is an integer array key.
				$field_type = Utils::get_field_type( $args );

				// Only the field args are filtered, and the field type is always the registered one.
				$args['field']         = (array) apply_filters( 'peroks_meta_fields_columns/field_control_args', $args['field'] ?? [], $field_type, $meta_key, null, $args );
				$args['field']['type'] = $field_type;

				// The editor splits and joins values with the same separator as the classic screens. It's set last,
				// so the separator filter doesn't run again on the resolved value in Utils::get_field_options().
				$separator = Utils::get_field_separator( $args );

				// The editor converts what its controls produce to the value's schema, like the classic saves.
				$schema = Schema::for_field( $args );

				// The sanitize_callback isn't sent to the editor: tell it if the color field has an alpha channel.
				if ( 'color' === $field_type ) {
					$args['field']['attributes']['enableAlpha'] = Utils::has_color_alpha( $args );
				}

				$args = array_intersect_key( $args, $allowed_keys );

				// The editor renders the description as HTML, like the classic screens.
				$args['description'] = Utils::kses_description( Utils::get_description( $args ) );
				$args['schema']      = Schema::for_editor( $schema );

				// The attributes are HTML attributes, like on the classic screens: the editor gets them as React props.
				if ( isset( $args['field']['attributes'] ) ) {
					$args['field']['attributes'] = Convert::to_props( (array) $args['field']['attributes'] );
				}

				if ( empty( $args['field']['options'] ) ) {
					unset( $args['field']['options'] );
					unset( $args['field']['store'] );
				} else {
					// Pre-resolve options into an explicit value/label list, like the classic controls
					// (see Utils::get_field_options()), so the client isn't left to guess key-vs-value
					// from the JSON shape, which loses the same information PHP's array_is_list() can't recover.
					$callback = static fn( array $option ): array => [
						'value' => (string) $option['value'],
						'label' => (string) $option['label'],
					];

					$args['field']['options'] = array_map( $callback, Utils::get_field_options( $args ) );
					unset( $args['field']['store'] );
				}

				$args['field']['separator'] = $separator;
			} );

			// Each field type's optional scripts and styles, only enqueued on screens with a field of that type.
			$field_types = static::get_field_types();

			foreach ( $fields as $meta_key => $args ) {
				$field_type = Utils::get_field_type( $args );
				$enqueue    = $field_types[ $field_type ]['enqueue_control'] ?? null;

				if ( is_callable( $enqueue ) ) {
					call_user_func( $enqueue, (string) $meta_key, $args ); // A numeric meta key is an integer array key.
				}
			}

			$sections = static::group_by_section( $fields );

			// Like Render::section() for term and user sections: only the section's own args are filtered. The sections
			// are already sorted, and the fields stay as registered.
			array_walk( $sections, function ( array &$section_args, int|string $section_key ): void {
				$section_key  = (string) $section_key; // A numeric section key is an integer array key.
				$filtered     = (array) apply_filters( 'peroks_meta_fields_columns/section_args', $section_args, $section_key );
				$section_args = array_merge( $filtered, [ 'fields' => $section_args['fields'] ] );
				$description  = Utils::get_description( $section_args );

				// The editor renders the description as HTML, like the classic screens.
				$section_args['description'] = Utils::kses_description( $description );
			} );

			wp_localize_script( $handle, 'peroksMetaFieldsColumnsPostSections', $sections );
		} );
	}

	/**
	 * Initialize an array of post meta columns.
	 */
	public function init_columns(): void {
		// Add meta columns to the posts table.
		add_filter( "manage_{$this->screen->id}_columns", function ( array $column_names ) {
			foreach ( $this->columns as $meta_key => $meta_args ) {
				$name   = Utils::get_column_name( $meta_args );
				$column = [ $meta_key => esc_html( $name ) ];
				Utils::insert_column( $column_names, $column, $meta_args );
			}
			return $column_names;
		} );

		// Display the post meta values in the columns.
		add_action( "manage_{$this->screen->post_type}_posts_custom_column", function ( string $column_name, int $post_id ): void {
			$args = $this->columns[ $column_name ] ?? [];

			if ( empty( $args ) ) {
				return;
			}

			// Get the post meta value or the registered default value.
			$value  = get_post_meta( $post_id, $column_name, $args['single'] ?? true );
			$render = $args['column']['render'] ?? null;

			// A render callback returns HTML and escapes it itself, the plain value is escaped here.
			$value = is_callable( $render )
				? call_user_func( $render, $value, $post_id, $column_name, $args )
				: esc_html( Convert::to_string( $value ) );

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, or by the render callback.
			echo $value;
		}, 10, 3 );
	}

	/**
	 * Initialize an array of hidden post meta columns.
	 */
	public function init_hidden_columns(): void {
		$columns = array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['hidden'] ?? false );
		} );

		if ( empty( $columns ) ) {
			return;
		}

		add_filter( 'default_hidden_columns', function ( array $hidden ) use ( $columns ): array {
			return array_merge( $hidden, array_keys( $columns ) );
		}, 10, 2 );
	}

	/**
	 * Initialize an array of sortable post meta columns.
	 */
	public function init_sortable_columns(): void {
		$columns = array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['sortable'] ?? false );
		} );

		if ( empty( $columns ) ) {
			return;
		}

		add_filter( "manage_{$this->screen->id}_sortable_columns", function ( array $sortable_columns ) use ( $columns ): array {
			// Mark meta columns as sortable.
			foreach ( $columns as $meta_key => $meta_args ) {
				$column_name = Utils::get_column_name( $meta_args );

				$sortable_columns[ $meta_key ] = [
					$meta_key,
					false,
					$column_name,
					// Translators: %s: column name.
					sprintf( __( 'Table ordered by %s.', 'peroks-meta-fields-columns' ), esc_html( $column_name ) ),
				];
			}
			return $sortable_columns;
		} );

		// Modify the main admin query to sort by post meta.
		add_action( 'parse_query', function ( WP_Query $query ) use ( $columns ): void {
			// Only modify the sorted main admin query.
			if ( ! $query->get( 'orderby' ) || ! $query->is_main_query() || ! $query->is_admin ) {
				return;
			}

			// Get the column keys to sort by and any existing meta queries.
			$order_by   = $query->get( 'orderby' );
			$meta_query = $query->get( 'meta_query' );

			// Get an array of column keys to sort by.
			$order_by = match ( gettype( $order_by ) ) {
				'string' => preg_split( '/[^\\w-]+/', trim( $order_by ) ) ?: [],
				default  => (array) $order_by,
			};

			// Get an array of existing meta queries.
			$meta_query = match ( true ) {
				empty( $meta_query ) => [],
				$meta_query instanceof WP_Meta_Query => $meta_query->queries,
				default => wp_parse_args( $meta_query ),
			};

			// Get sortable columns matching the 'orderby' query arg.
			// Usually none or one, but multiple columns are possible.
			$columns = array_intersect_key( $columns, array_flip( $order_by ) );

			// Don't override an existing meta query clause with the same name.
			$columns = array_diff_key( $columns, $meta_query );

			if ( empty( $columns ) ) {
				return;
			}

			// Build meta query to sort by a post meta column, in a group of its own. The groups match every post, so
			// they are ANDed with the existing meta query as a whole: an OR in it must not list every post. They come
			// first, so core sorts by the named clause, even when the existing meta query starts with the same key.
			$meta_queries = [ 'relation' => 'AND' ];

			foreach ( $columns as $meta_key => $meta_args ) {
				$meta_queries[] = [
					'relation' => 'OR',

					// Sorts by meta value: its join is limited to the meta key, so a post without it sorts as NULL,
					// first or last, instead of by another of its meta values. Named and first, for core's orderby.
					$meta_key  => [
						'key'     => $meta_key,
						'compare' => 'NOT EXISTS',
						'type'    => Utils::get_column_sort_type( $meta_args ),
					],

					// Needed to include posts with the meta key.
					[
						'key'     => $meta_key,
						'compare' => 'EXISTS',
					],
				];
			}

			if ( $meta_query ) {
				$meta_queries[] = $meta_query;
			}

			$query->set( 'meta_query', $meta_queries );
		}, 50 );
	}

	/**
	 * Gets an SQL condition matching posts with a searchable meta value containing the search string.
	 *
	 * A correlated EXISTS subquery, to OR into core's search condition. Unlike a join, it neither multiplies rows nor
	 * changes the query's meta_query.
	 *
	 * @param array  $meta_keys The searchable meta keys.
	 * @param string $search The search string.
	 */
	protected static function get_meta_search_sql( array $meta_keys, string $search ): string {
		global $wpdb;

		$keys = join( ', ', array_fill( 0, count( $meta_keys ), '%s' ) );
		$sql  = join( ' ', [
			"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS peroks_meta_fields_columns_search",
			"WHERE peroks_meta_fields_columns_search.post_id = {$wpdb->posts}.ID",
			"AND peroks_meta_fields_columns_search.meta_key IN ( {$keys} )",
			'AND peroks_meta_fields_columns_search.meta_value LIKE %s )',
		] );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL and placeholders, built above.
		return $wpdb->prepare( $sql, array_merge( $meta_keys, [ '%' . $wpdb->esc_like( $search ) . '%' ] ) );
	}

	/**
	 * Initialize an array of searchable post meta keys.
	 */
	public function init_searchable_columns(): void {
		$meta_keys = array_keys( array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['searchable'] ?? false );
		} ) );

		if ( empty( $meta_keys ) ) {
			return;
		}

		// Also find posts with a searchable meta value containing the search string, ORed into core's search condition.
		add_filter( 'posts_search', function ( string $search, WP_Query $query ) use ( $meta_keys ): string {
			if ( $search && $query->is_main_query() && $query->is_admin && $query->is_search() ) {
				// Core's search clause starts with AND (it's appended to WHERE 1=1), so after 1=1 it forms one condition,
				// ORed with the meta match. AND binds before OR.
				$exists = static::get_meta_search_sql( $meta_keys, $query->get( 's' ) );
				$search = " AND ( 1=1 {$search} OR {$exists} ) ";
			}
			return $search;
		}, 10, 2 );
	}

	/**
	 * Enqueues the shared block editor script and style, `peroks-meta-fields-columns-editor`.
	 */
	public function enqueue_assets(): string {
		$asset_path = Plugin::path( 'build/editor/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle = 'peroks-meta-fields-columns-editor';
			$style  = Plugin::url( 'build/editor/index.css' );
			$script = Plugin::url( 'build/editor/index.js' );
			$asset  = require $asset_path;
			$deps   = $asset['dependencies'];

			wp_enqueue_style( $handle, $style, [], $asset['version'] );
			wp_enqueue_script( $handle, $script, $deps, $asset['version'], [ 'strategy' => 'defer' ] );

			// This script is enqueued manually rather than through block registration, which
			// would set up its translations.
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );

			return $handle;
		}

		return '';
	}

	/**
	 * Enqueues the block editor script and style of a built-in post meta field type.
	 *
	 * Built from `src/editor/{type}-field/` and enqueued as `peroks-meta-fields-columns-editor-{type}`.
	 * The script adds the field type's 'peroksMetaFieldsColumns.editor.RenderField' filter.
	 *
	 * @param string $key The post meta key.
	 * @param array  $args The post meta args.
	 */
	public static function enqueue_field( string $key, array $args ): void {
		$field_type = Utils::get_field_type( $args );
		$field_path = "build/editor/{$field_type}-field/index";
		$asset_path = Plugin::path( "{$field_path}.asset.php" );

		if ( file_exists( $asset_path ) ) {
			$handle     = "peroks-meta-fields-columns-editor-{$field_type}";
			$script_url = Plugin::url( "{$field_path}.js" );
			$style_url  = Plugin::url( "{$field_path}.css" );
			$asset      = require $asset_path;

			wp_enqueue_script( $handle, $script_url, $asset['dependencies'], $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );

			if ( file_exists( Plugin::path( "{$field_path}.css" ) ) ) {
				wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
			}
		}
	}
}
