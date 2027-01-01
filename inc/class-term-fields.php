<?php
/**
 * Handle term meta fields and columns.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Screen;
use WP_Term;
use WP_Term_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Handle term meta fields and columns.
 */
class Term_Fields extends Base_Sections {

	/**
	 * The term meta object type.
	 */
	const OBJECT_TYPE = 'term';

	/**
	 * The current screen object.
	 *
	 * @var WP_Screen The current screen.
	 */
	public WP_Screen $screen;

	/**
	 * An array of registered term meta columns.
	 *
	 * @var array An associative array of term meta key/args.
	 */
	public array $columns = [];

	/**
	 * Constructor.
	 */
	protected function __construct() {
		parent::__construct();

		// Trigger the 'current_screen' action when adding or quick editing a term via AJAX.
		add_action( 'admin_init', [ $this, 'set_ajax_screen' ] );

		// Initialize term meta fields and columns on the current screen.
		add_action( 'current_screen', [ $this, 'init' ], 5 );
	}

	/**
	 * Renders an add term section.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args.
	 *
	 * @return string The rendered section markup.
	 */
	public static function render_add_term_section( string $section_key, array $section_args ): string {
		// Skip default section for terms.
		if ( 'default' === $section_key ) {
			return '';
		}

		// Render section.
		$section = Render::section( $section_key, $section_args );

		// Output section markup if not empty.
		if ( $section ) {
			return sprintf( '
				<div id="%s" class="%s form-field">
					%s
				</div>',
				esc_attr( Utils::get_section_id( $section_key ) ),
				esc_attr( Utils::get_section_class() ),
				$section
			);
		}
		return '';
	}

	/**
	 * Renders an edit term section.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args.
	 *
	 * @return string The rendered section markup.
	 */
	public static function render_edit_term_section( string $section_key, array $section_args ): string {
		// Skip default section for terms.
		if ( 'default' === $section_key ) {
			return '';
		}

		// Render section.
		$section = Render::section( $section_key, $section_args );

		// Output section markup if not empty.
		if ( $section ) {
			return sprintf( '
				<tr id="%s" class="%s form-field">
					<th scope="row" colspan="2">
						%s
					</th>
				</tr>',
				esc_attr( Utils::get_section_id( $section_key ) ),
				esc_attr( Utils::get_section_class() ),
				$section
			);
		}
		return '';
	}

	/**
	 * Renders a single add term field.
	 *
	 * @param string $key The term meta key.
	 * @param array  $args The term meta args.
	 */
	public static function render_add_term_field( string $key, array $args ): string {
		// Get the registered default value.
		$value = $args['default'] ?? '';

		// Lets each field type's control adjust its own rendering for this context;
		// see Render::richtext_control() for why richtext needs to.
		$args['field']['context'] = 'add_term';

		// Render label, field and description.
		$output   = [];
		$output[] = Render::field_label( $key, $args );
		$output[] = Render::field_control( $key, $value, $args );
		$output[] = Render::field_description( $key, $args );

		$field_type = Utils::get_field_type( $args );
		$markup     = sprintf( '
			<div class="%s form-field">
				%s
			</div>',
			esc_attr( Utils::get_field_class( $field_type ) ),
			join( "\n", array_filter( $output ) )
		);

		return apply_filters( 'peroks_meta_fields_columns/term/render_add_field', $markup, $field_type, $key, $args );
	}

	/**
	 * Renders a single edit term field.
	 *
	 * @param string $key The term meta key.
	 * @param array  $args The term meta args.
	 * @param int    $term_id The term ID.
	 */
	public static function render_edit_term_field( string $key, array $args, int $term_id ): string {
		// Get the term meta value or the registered default value.
		$value = get_term_meta( $term_id, $key, $args['single'] ?? true );

		// Lets each field type's control adjust its own rendering for this context.
		$args['field']['context'] = 'edit_term';

		// Render field and description.
		$output   = [];
		$output[] = Render::field_control( $key, $value, $args );
		$output[] = Render::field_description( $key, $args );

		$field_type = Utils::get_field_type( $args );
		$markup     = sprintf( '
			<tr class="%s">
				<th scope="row">
					%s
				</th>
				<td>
					%s
				</td>
			</tr>',
			esc_attr( Utils::get_field_class( $field_type ) ),
			Render::field_label( $key, $args ),
			join( "\n", array_filter( $output ) )
		);

		return apply_filters( 'peroks_meta_fields_columns/term/render_edit_field', $markup, $field_type, $key, $args, $term_id );
	}

	/**
	 * Renders an add term section and all its fields.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args containing label, description and fields.
	 */
	public static function render_add_term_section_fields( string $section_key, array $section_args ): string {
		// Render section fields.
		$output = array_map( function ( string $meta_key, array $meta_args ): string {
			return static::render_add_term_field( $meta_key, $meta_args );
		}, array_keys( $section_args['fields'] ), $section_args['fields'] );

		// Merge section and fields markup.
		if ( array_filter( $output ) ) {
			$section = static::render_add_term_section( $section_key, $section_args );

			array_unshift( $output, $section );
			return join( "\n", array_filter( $output ) );
		}

		return '';
	}

	/**
	 * Render an array of term meta fields on the edit term page.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args containing label, description and fields.
	 * @param int    $term_id The term ID.
	 */
	public static function render_edit_term_section_fields( string $section_key, array $section_args, int $term_id ): string {
		// Render section fields.
		$output = array_map( function ( string $meta_key, array $meta_args ) use ( $term_id ): string {
			return static::render_edit_term_field( $meta_key, $meta_args, $term_id );
		}, array_keys( $section_args['fields'] ), $section_args['fields'] );

		// Merge section and fields markup.
		if ( array_filter( $output ) ) {
			$section = static::render_edit_term_section( $section_key, $section_args );

			array_unshift( $output, $section );
			return join( "\n", array_filter( $output ) );
		}

		return '';
	}

	/**
	 * Triggers the 'current_screen' action when adding or quick editing a term via AJAX.
	 *
	 * Core doesn't set a screen in these AJAX requests. Adding a term stores its values, and both render the term's
	 * list table row, which needs the columns.
	 */
	public function set_ajax_screen(): void {
		if ( wp_doing_ajax() ) {
			// We don't store anything here, just getting the screen base. Core verifies the nonce and capability.
			// If either check fails, core terminates the request with an error before anything is stored.
			// sanitize_key() sanitizes the values on its own. The filter_input() filter is only for static checks.
			$screen = match ( sanitize_key( (string) filter_input( INPUT_POST, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ) ) {
				'add-tag'         => sanitize_key( (string) filter_input( INPUT_POST, 'screen', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ),
				'inline-save-tax' => sanitize_key( 'edit-' . filter_input( INPUT_POST, 'taxonomy', FILTER_SANITIZE_FULL_SPECIAL_CHARS ) ),
				default           => '',
			};

			if ( $screen ) {
				WP_Screen::get( $screen )->set_current_screen();
			}
		}
	}

	/**
	 * Initialize term meta fields and columns.
	 *
	 * @param WP_Screen $screen The current screen.
	 */
	public function init( WP_Screen $screen ): void {
		// Only proceed on term-related screens.
		if ( ! in_array( $screen->base, [ 'edit-tags', 'term' ], true ) ) {
			return;
		}

		// Get all registered term meta keys for the current taxonomy.
		$meta_keys = array_merge(
			get_registered_meta_keys( static::OBJECT_TYPE ),
			get_registered_meta_keys( static::OBJECT_TYPE, $screen->taxonomy ),
		);

		if ( empty( $meta_keys ) ) {
			return;
		}

		// All meta with a field. Which of them the current user can edit is checked where core provides
		// the term's ID: when the edit form is rendered and when its values are stored.
		$this->screen  = $screen;
		$this->fields  = array_filter( $meta_keys, [ static::class, 'has_field_type' ] );
		$this->columns = array_filter( $meta_keys, [ Utils::class, 'has_column' ] );

		// Sort fields by priority.
		uasort( $this->fields, function ( array $a, array $b ): int {
			return ( $a['field']['priority'] ?? 10 ) <=> ( $b['field']['priority'] ?? 10 );
		} );

		// Initialize term meta fields.
		if ( $this->fields ) {
			$this->fields = static::resolve_bindings( $this->fields );
			add_action( 'current_screen', [ $this, 'init_fields' ] );
		}

		// Initialize term meta columns.
		if ( $this->columns && 'edit-tags' === $this->screen->base ) {
			add_action( 'current_screen', [ $this, 'init_columns' ] );
			add_action( 'current_screen', [ $this, 'init_hidden_columns' ] );
			add_action( 'current_screen', [ $this, 'init_sortable_columns' ] );
			add_action( 'current_screen', [ $this, 'init_searchable_columns' ] );
		}
	}

	/**
	 * Initialize an array of term meta fields of the given taxonomy.
	 */
	public function init_fields(): void {
		$taxonomy_obj = get_taxonomy( $this->screen->taxonomy );
		$capability   = $taxonomy_obj ? $taxonomy_obj->cap->manage_terms : 'manage_categories';

		if ( ! current_user_can( $capability ) ) {
			return;
		}

		// Term list page (edit-tags.php): render the fields in its Add New Term form.
		if ( 'edit-tags' === $this->screen->base ) {
			foreach ( static::group_by_section( $this->fields ) as $section_key => $section_args ) {
				add_action( "{$this->screen->taxonomy}_add_form_fields", function () use ( $section_key, $section_args ): void {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where the markup is built, see Render.
					echo static::render_add_term_section_fields( (string) $section_key, $section_args );
				}, $section_args['priority'] ?? 10 );
			}

			// Both forms save on this screen: Add New Term (here, or in admin-ajax.php with the screen set by
			// set_ajax_screen()) and the edit form, which posts to edit-tags.php. The hooks fire for every term another
			// plugin adds or updates in the same request too. Core passes the form's POST as the args, so a term is only
			// stored when it's the form's: the added term, or the edited term's ID. A quick edit has neither.
			add_action( "created_{$this->screen->taxonomy}", function ( int $term_id, int $tt_id, array $args ): void {
				if ( isset( $args['action'] ) && 'add-tag' === $args['action'] ) {
					// The nonce of core's Add New Term form, verified before anything is read or stored.
					$this->store_values( $term_id, 'add-tag', '_wpnonce_add-tag' );
				}
			}, 10, 3 );

			add_action( "edited_{$this->screen->taxonomy}", function ( int $term_id, int $tt_id, array $args ): void {
				if ( isset( $args['tag_ID'] ) && absint( $args['tag_ID'] ) === $term_id ) {
					// The nonce of core's Edit Term form, verified before anything is read or stored.
					$this->store_values( $term_id, 'update-tag_' . $term_id );
				}
			}, 10, 3 );
		}

		// Term edit page (term.php): render the fields in its Edit Term form.
		if ( 'term' === $this->screen->base ) {
			foreach ( static::group_by_section( $this->fields ) as $section_key => $section_args ) {
				add_action( "{$this->screen->taxonomy}_edit_form_fields", function ( WP_Term $term ) use ( $section_key, $section_args ): void {
					// The section's fields the current user can edit on the term that core displays.
					$fields                 = static::resolve_bindings( $this->get_editable_fields( $term->term_id ) );
					$section_args['fields'] = array_intersect_key( $fields, $section_args['fields'] );

					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where the markup is built, see Render.
					echo static::render_edit_term_section_fields( (string) $section_key, $section_args, $term->term_id );
				}, $section_args['priority'] ?? 10 );
			}
		}
	}

	/**
	 * Initialize an array of term meta columns.
	 */
	public function init_columns(): void {
		// Add meta columns to the terms table.
		add_filter( "manage_{$this->screen->id}_columns", function ( array $column_names ) {
			foreach ( $this->columns as $meta_key => $meta_args ) {
				$name   = Utils::get_column_name( $meta_args );
				$column = [ $meta_key => esc_html( $name ) ];
				Utils::insert_column( $column_names, $column, $meta_args );
			}
			return $column_names;
		} );

		// Display the term meta values in the columns.
		add_filter( "manage_{$this->screen->taxonomy}_custom_column", function ( string $output, string $column_name, int $term_id ) {
			$args = $this->columns[ $column_name ] ?? [];

			if ( empty( $args ) ) {
				return $output;
			}

			// Get the term meta value or the registered default value.
			$value  = get_term_meta( $term_id, $column_name, $args['single'] ?? true );
			$render = $args['column']['render'] ?? null;

			// A render callback returns HTML and escapes it itself, the plain value is escaped here.
			$value = is_callable( $render )
				? (string) call_user_func( $render, $value, $term_id, $column_name, $args )
				: esc_html( Convert::to_string( $value ) );

			// A value of 0 is kept.
			return join( ' ', array_filter( [ $output, $value ], 'strlen' ) );
		}, 10, 3 );
	}

	/**
	 * Initialize an array of hidden term meta columns.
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
	 * Initialize an array of sortable term meta columns.
	 */
	public function init_sortable_columns(): void {
		$columns = array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['sortable'] ?? false );
		} );

		if ( empty( $columns ) ) {
			return;
		}

		add_filter( "manage_{$this->screen->id}_sortable_columns", function ( array $sortable ) use ( $columns ): array {
			// Mark meta columns as sortable.
			foreach ( $columns as $meta_key => $meta_args ) {
				$column_name = Utils::get_column_name( $meta_args );

				$sortable[ $meta_key ] = [
					$meta_key,
					false,
					$column_name,
					// Translators: %s: column name.
					sprintf( __( 'Table ordered by %s.', 'peroks-meta-fields-columns' ), esc_html( $column_name ) ),
				];
			}
			return $sortable;
		} );

		// Modify the query to sort by term meta.
		add_action( 'parse_term_query', function ( WP_Term_Query $query ) use ( $columns ): void {
			$query_args = $query->query_vars ?? [];

			if ( empty( $query_args['orderby'] ) || empty( $query_args['taxonomy'] ) ) {
				return;
			}

			if ( ! in_array( $this->screen->taxonomy, (array) $query_args['taxonomy'], true ) ) {
				return;
			}

			// Convert the 'orderby' query arg into an array of column names.
			$order_by = match ( gettype( $query_args['orderby'] ) ) {
				'string' => preg_split( '/[^\\w-]+/', trim( $query_args['orderby'] ) ) ?: [],
				default  => (array) $query_args['orderby'],
			};

			// Get an array of existing meta queries.
			$meta_query = wp_parse_args( $query_args['meta_query'] ?? [] );

			// Get sortable columns matching the 'orderby' query arg.
			// Usually none or one, but multiple columns are possible.
			$columns = array_intersect_key( $columns, array_flip( $order_by ) );

			// Don't override an existing meta query clause with the same name.
			$columns = array_diff_key( $columns, $meta_query );

			if ( empty( $columns ) ) {
				return;
			}

			// Build meta query to sort by a term meta column, in a group of its own. The groups match every term, so
			// they are ANDed with the existing meta query as a whole: an OR in it must not list every term. They come
			// first, so core sorts by the named clause, even when the existing meta query starts with the same key.
			$meta_queries = [ 'relation' => 'AND' ];

			foreach ( $columns as $meta_key => $meta_args ) {
				$meta_queries[] = [
					'relation' => 'OR',

					// Sorts by meta value: its join is limited to the meta key, so a term without it sorts as NULL,
					// first or last, instead of by another of its meta values. Named and first, for core's orderby.
					$meta_key  => [
						'key'     => $meta_key,
						'compare' => 'NOT EXISTS',
						'type'    => Utils::get_column_sort_type( $meta_args ),
					],

					// Needed to include terms with the meta key.
					[
						'key'     => $meta_key,
						'compare' => 'EXISTS',
					],
				];
			}

			if ( $meta_query ) {
				$meta_queries[] = $meta_query;
			}

			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Sorting by a meta column needs a meta query, there is no other way.
			$query_args['meta_query'] = $meta_queries;
			$query->query_vars        = $query_args;
		}, 50 );
	}

	/**
	 * Gets an SQL condition matching terms with a searchable meta value containing the search string.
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
			"EXISTS ( SELECT 1 FROM {$wpdb->termmeta} AS peroks_meta_fields_columns_search",
			'WHERE peroks_meta_fields_columns_search.term_id = t.term_id',
			"AND peroks_meta_fields_columns_search.meta_key IN ( {$keys} )",
			'AND peroks_meta_fields_columns_search.meta_value LIKE %s )',
		] );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL and placeholders, built above.
		return $wpdb->prepare( $sql, array_merge( $meta_keys, [ '%' . $wpdb->esc_like( $search ) . '%' ] ) );
	}

	/**
	 * Initialize an array of searchable term meta keys.
	 */
	public function init_searchable_columns(): void {
		$meta_keys = array_keys( array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['searchable'] ?? false );
		} ) );

		if ( empty( $meta_keys ) ) {
			return;
		}

		// Also find terms with a searchable meta value containing the search string, ORed into core's search condition.
		add_filter( 'terms_clauses', function ( array $clauses, $taxonomies, array $args ) use ( $meta_keys ): array {
			$search = $args['search'] ?? '';

			if ( $search && in_array( $this->screen->taxonomy, (array) $taxonomies, true ) ) {
				global $wpdb;

				// Core's own search condition, built like WP_Term_Query::get_search_sql() does.
				$like   = '%' . $wpdb->esc_like( $search ) . '%';
				$core   = $wpdb->prepare( '((t.name LIKE %s) OR (t.slug LIKE %s))', $like, $like );
				$exists = static::get_meta_search_sql( $meta_keys, $search );

				$clauses['where'] = str_replace( $core, "( {$core} OR {$exists} )", $clauses['where'] );
			}
			return $clauses;
		}, 10, 3 );
	}

	/**
	 * Checks capability and nonce, then converts, validates, sanitizes and stores term meta values.
	 *
	 * A submitted value is sanitized twice before it reaches the database: by core's schema function in
	 * Sanitizer::prepare(), then by the key's sanitize_callback, registered in code or added by this plugin.
	 *
	 * @param int    $term_id      The term ID.
	 * @param string $nonce_action The nonce action of core's form.
	 * @param string $nonce_name   The request name of the nonce.
	 */
	public function store_values( int $term_id, string $nonce_action, string $nonce_name = '_wpnonce' ): void {
		// User capability: bail out early if the current user can not edit the new or modified term.
		if ( ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}

		// Nonce: Check the core nonce before unsafe data is read or stored. A failed check terminates the request.
		check_admin_referer( $nonce_action, $nonce_name );

		// Iterate over the term meta fields and convert, validate, sanitize and store each submitted value.
		foreach ( $this->fields as $meta_key => $args ) {
			// Meta capability: only store fields that the current user can edit.
			if ( ! current_user_can( 'edit_term_meta', $term_id, $meta_key ) ) {
				continue;
			}

			// The fallback value when nothing is submitted, i.e. with no checkbox ticked.
			$fallback = match ( Utils::get_field_type( $args ) ) {
				'multibox'           => [],
				'checkbox', 'toggle' => false,
				default              => null,
			};

			// This value is validated and sanitized below, and by the key's sanitize_callback when it's stored.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$value = isset( $_POST[ $meta_key ] ) ? wp_unslash( $_POST[ $meta_key ] ) : $fallback;

			// Skip a field that wasn't submitted.
			if ( is_null( $value ) ) {
				continue;
			}

			// Convert, validate and sanitize the value, like the block editor and the REST API do.
			$value = Sanitizer::prepare( $value, $args );

			// Skip an invalid value, so the current value stays.
			if ( is_wp_error( $value ) ) {
				continue;
			}

			$value = apply_filters( 'peroks_meta_fields_columns/term/store_meta_value', $value, $term_id, $meta_key, $args );

			if ( is_null( $value ) ) {
				// Like a REST save: null removes the value, so the default applies.
				delete_term_meta( $term_id, wp_slash( $meta_key ) );
			} else {
				// Core calls the key's sanitize_callback before storing the value.
				update_term_meta( $term_id, wp_slash( $meta_key ), wp_slash( $value ) );
			}
		}
	}
}
