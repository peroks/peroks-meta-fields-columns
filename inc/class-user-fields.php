<?php
/**
 * Handle user meta fields and columns.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Screen;
use WP_User;
use WP_User_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Handle user meta fields and columns.
 */
class User_Fields extends Base_Sections {

	/**
	 * The user meta object type.
	 */
	const OBJECT_TYPE = 'user';

	/**
	 * The current screen object.
	 *
	 * @var WP_Screen The current screen.
	 */
	public WP_Screen $screen;

	/**
	 * An array of registered user meta columns.
	 *
	 * @var array An associative array of user meta key/args.
	 */
	public array $columns = [];

	/**
	 * Constructor.
	 */
	protected function __construct() {
		parent::__construct();

		// Initialize the user meta fields and columns on the current screen.
		add_action( 'current_screen', [ $this, 'init' ], 5 );
	}

	/**
	 * Renders a user section.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args.
	 *
	 * @return string The rendered section markup.
	 */
	public static function render_section( string $section_key, array $section_args ): string {
		// Skip default section for users.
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
	 * Renders a single user meta field.
	 *
	 * @param string $key The user meta key.
	 * @param array  $args The user meta args.
	 * @param int    $user_id The user ID.
	 */
	public static function render_field( string $key, array $args, int $user_id ): string {
		// Get the user meta value or the registered default value.
		$value = get_user_meta( $user_id, $key, $args['single'] ?? true );

		// Lets each field type's control adjust its own rendering for this context.
		$args['field']['context'] = 'edit_user';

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

		return apply_filters( 'peroks_meta_fields_columns/user/render_field', $markup, $field_type, $key, $args, $user_id );
	}

	/**
	 * Renders a user section and all its fields.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args containing label, description and fields.
	 * @param int    $user_id The user ID.
	 */
	public static function render_section_fields( string $section_key, array $section_args, int $user_id ): string {
		// Render section fields.
		$output = array_map( function ( string $meta_key, array $meta_args ) use ( $user_id ): string {
			return static::render_field( $meta_key, $meta_args, $user_id );
		}, array_keys( $section_args['fields'] ), $section_args['fields'] );

		// Merge section and fields markup.
		if ( array_filter( $output ) ) {
			$section = static::render_section( $section_key, $section_args );

			return sprintf( '
				<table class="form-table" role="presentation">
					%s
					%s
				</table>',
				$section ? sprintf( '<thead>%s</thead>', $section ) : '',
				sprintf( '<tbody>%s</tbody>', join( "\n", array_filter( $output ) ) )
			);
		}

		return '';
	}

	/**
	 * Initialize user meta fields and columns.
	 *
	 * @param WP_Screen $screen The current screen.
	 */
	public function init( WP_Screen $screen ): void {
		// Only proceed on user-related screens.
		if ( ! in_array( $screen->base, [ 'users', 'user-edit', 'profile' ], true ) ) {
			return;
		}

		// Get all registered user meta keys.
		$meta_keys = get_registered_meta_keys( static::OBJECT_TYPE );

		if ( empty( $meta_keys ) ) {
			return;
		}

		// All meta with a field. Which of them the current user can edit is checked where core provides
		// the user's ID: when the form is rendered and when its values are stored.
		$this->screen  = $screen;
		$this->fields  = array_filter( $meta_keys, [ static::class, 'has_field_type' ] );
		$this->columns = array_filter( $meta_keys, [ Utils::class, 'has_column' ] );

		// Sort fields by priority.
		uasort( $this->fields, function ( array $a, array $b ): int {
			return ( $a['field']['priority'] ?? 10 ) <=> ( $b['field']['priority'] ?? 10 );
		} );

		// Initialize user meta fields on user profile pages.
		if ( $this->fields && in_array( $this->screen->base, [ 'user-edit', 'profile' ], true ) ) {
			$this->fields = static::resolve_bindings( $this->fields );
			add_action( 'current_screen', [ $this, 'init_fields' ] );
		}

		// Initialize user meta columns in user tables.
		if ( $this->columns && 'users' === $this->screen->base ) {
			add_action( 'current_screen', [ $this, 'init_columns' ] );
			add_action( 'current_screen', [ $this, 'init_hidden_columns' ] );
			add_action( 'current_screen', [ $this, 'init_sortable_columns' ] );
			add_action( 'current_screen', [ $this, 'init_searchable_columns' ] );
		}
	}

	/**
	 * Initialize an array of user meta fields.
	 */
	public function init_fields(): void {
		// Render and store user fields on the own profile page.
		if ( 'profile' === $this->screen->base && current_user_can( 'read' ) ) {
			foreach ( static::group_by_section( $this->fields ) as $section_key => $section_args ) {
				add_action( 'show_user_profile', function ( WP_User $user ) use ( $section_key, $section_args ): void {
					// The section's fields the current user can edit on the user that core displays.
					$fields                 = static::resolve_bindings( $this->get_editable_fields( $user->ID ) );
					$section_args['fields'] = array_intersect_key( $fields, $section_args['fields'] );

					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where the markup is built, see Render.
					echo static::render_section_fields( (string) $section_key, $section_args, $user->ID );
				}, $section_args['priority'] ?? 10 );
			}

			// Store the values when the own profile is saved.
			add_action( 'personal_options_update', [ $this, 'store_values' ] );
		}

		// Render and store user fields on other users' profile pages.
		if ( 'user-edit' === $this->screen->base && current_user_can( 'edit_users' ) ) {
			foreach ( static::group_by_section( $this->fields ) as $section_key => $section_args ) {
				add_action( 'edit_user_profile', function ( WP_User $user ) use ( $section_key, $section_args ): void {
					// The section's fields the current user can edit on the user that core displays.
					$fields                 = static::resolve_bindings( $this->get_editable_fields( $user->ID ) );
					$section_args['fields'] = array_intersect_key( $fields, $section_args['fields'] );

					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where the markup is built, see Render.
					echo static::render_section_fields( (string) $section_key, $section_args, $user->ID );
				}, $section_args['priority'] ?? 10 );
			}

			// Store the values when another user's profile is saved.
			add_action( 'edit_user_profile_update', [ $this, 'store_values' ] );
		}
	}

	/**
	 * Initialize an array of user meta columns.
	 */
	public function init_columns(): void {
		// Add meta columns to the users table.
		add_filter( 'manage_users_columns', function ( array $column_names ) {
			foreach ( $this->columns as $meta_key => $meta_args ) {
				$name   = Utils::get_column_name( $meta_args );
				$column = [ $meta_key => esc_html( $name ) ];
				Utils::insert_column( $column_names, $column, $meta_args );
			}
			return $column_names;
		} );

		// Display the user meta values in the columns.
		add_filter( 'manage_users_custom_column', function ( string $output, string $column_name, int $user_id ) {
			$args = $this->columns[ $column_name ] ?? [];

			if ( empty( $args ) ) {
				return $output;
			}

			// Get the user meta value or the registered default value.
			$value  = get_user_meta( $user_id, $column_name, $args['single'] ?? true );
			$render = $args['column']['render'] ?? null;

			// A render callback returns HTML and escapes it itself, the plain value is escaped here.
			$value = is_callable( $render )
				? (string) call_user_func( $render, $value, $user_id, $column_name, $args )
				: esc_html( Convert::to_string( $value ) );

			// A value of 0 is kept.
			return join( ' ', array_filter( [ $output, $value ], 'strlen' ) );
		}, 10, 3 );
	}

	/**
	 * Initialize an array of hidden user meta columns.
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
	 * Initialize an array of sortable user meta columns.
	 */
	public function init_sortable_columns(): void {
		$columns = array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['sortable'] ?? false );
		} );

		if ( empty( $columns ) ) {
			return;
		}

		add_filter( 'manage_users_sortable_columns', function ( array $sortable ) use ( $columns ): array {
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

		// Modify the query to sort by user meta.
		add_filter( 'users_list_table_query_args', function ( array $query_args ) use ( $columns ): array {
			if ( empty( $query_args['orderby'] ) ) {
				return $query_args;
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
				return $query_args;
			}

			// Build meta query to sort by a user meta column, in a group of its own. The groups match every user, so
			// they are ANDed with the existing meta query as a whole: an OR in it must not list every user. They come
			// first, so core sorts by the named clause, even when the existing meta query starts with the same key.
			$meta_queries = [ 'relation' => 'AND' ];

			foreach ( $columns as $meta_key => $meta_args ) {
				$meta_queries[] = [
					'relation' => 'OR',

					// Sorts by meta value: its join is limited to the meta key, so a user without it sorts as NULL,
					// first or last, instead of by another of its meta values. Named and first, for core's orderby.
					$meta_key  => [
						'key'     => $meta_key,
						'compare' => 'NOT EXISTS',
						'type'    => Utils::get_column_sort_type( $meta_args ),
					],

					// Needed to include users with the meta key.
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
			return $query_args;
		}, 50 );
	}

	/**
	 * Gets an SQL condition matching users with a searchable meta value containing the search string.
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
			"EXISTS ( SELECT 1 FROM {$wpdb->usermeta} AS peroks_meta_fields_columns_search",
			// phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.user_meta__wpdb__users -- The users list table's own query.
			"WHERE peroks_meta_fields_columns_search.user_id = {$wpdb->users}.ID",
			"AND peroks_meta_fields_columns_search.meta_key IN ( {$keys} )",
			'AND peroks_meta_fields_columns_search.meta_value LIKE %s )',
		] );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL and placeholders, built above.
		return $wpdb->prepare( $sql, array_merge( $meta_keys, [ '%' . $wpdb->esc_like( $search ) . '%' ] ) );
	}

	/**
	 * Initialize an array of searchable user meta keys.
	 */
	public function init_searchable_columns(): void {
		$meta_keys = array_keys( array_filter( $this->columns, function ( array $args ): bool {
			return boolval( $args['column']['searchable'] ?? false );
		} ) );

		if ( empty( $meta_keys ) ) {
			return;
		}

		// Mark the list table's user query, so other user queries on the screen keep their own search.
		add_filter( 'users_list_table_query_args', function ( array $query_args ): array {
			$query_args['peroks_meta_fields_columns_list_table'] = true;
			return $query_args;
		} );

		// Remember the list table's search and final search columns, to find core's search condition below.
		add_filter( 'user_search_columns', function ( array $columns, string $search, WP_User_Query $query ): array {
			if ( $query->get( 'peroks_meta_fields_columns_list_table' ) ) {
				$query->set( 'peroks_meta_fields_columns_search', [ $search, $columns ] );
			}
			return $columns;
		}, PHP_INT_MAX, 3 );

		// Also find users with a searchable meta value containing the search string, ORed into core's search condition.
		add_action( 'pre_user_query', function ( WP_User_Query $query ) use ( $meta_keys ): void {
			[ $search, $columns ] = $query->get( 'peroks_meta_fields_columns_search' ) ?? [ '', [] ];

			// get_search_sql() is protected, callable through WP_User_Query::__call() for backward compatibility.
			if ( $search && is_callable( [ $query, 'get_search_sql' ] ) ) {
				// Core's own search condition, with the wildcards core derives from the search query var.
				$raw  = trim( (string) $query->get( 'search' ) );
				$wild = match ( true ) {
					str_starts_with( $raw, '*' ) && str_ends_with( $raw, '*' ) => 'both',
					str_starts_with( $raw, '*' ) => 'leading',
					str_ends_with( $raw, '*' ) => 'trailing',
					default => false,
				};

				$core   = $query->get_search_sql( $search, $columns, $wild );
				$exists = static::get_meta_search_sql( $meta_keys, $search );

				$query->query_where = str_replace( $core, substr( $core, 0, -1 ) . " OR {$exists})", $query->query_where );
			}
		} );
	}

	/**
	 * Store new or updated user meta values.
	 *
	 * @param int $user_id The user ID.
	 */
	public function store_values( int $user_id ): void {
		// Capability: nothing is stored unless the current user can edit the user.
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// The sanitized submitted values of the fields the current user can edit.
		// Verifies the core nonce and the current user's edit capability for each single meta key.
		$values = $this->read_submitted_values( $user_id, '', 'update-user_' . $user_id );

		foreach ( $values as $meta_key => $value ) {
			$args  = $this->fields[ $meta_key ];
			$value = Utils::get_storable_value( $value, $args );
			$value = apply_filters( 'peroks_meta_fields_columns/user/store_meta_value', $value, $user_id, $meta_key, $args );

			// The sanitized copy and the default are only compared. Core sanitizes the value when it is stored.
			$sanitized = isset( $value ) ? sanitize_meta( $meta_key, $value, static::OBJECT_TYPE ) : null;
			$default   = get_metadata_default( static::OBJECT_TYPE, $user_id, $meta_key, $args['single'] );

			if ( array_key_exists( 'default', $args ) ) {
				// Only a registered default. Sanitizing the empty one could change it.
				$default = sanitize_meta( $meta_key, $default, static::OBJECT_TYPE );
			}

			if ( metadata_exists( static::OBJECT_TYPE, $user_id, $meta_key ) ) {
				// The currently stored value is only compared.
				$current = get_metadata( static::OBJECT_TYPE, $user_id, $meta_key, $args['single'] );
				$current = sanitize_meta( $meta_key, $current, static::OBJECT_TYPE );

				// A null or default value is deleted, so the default applies, like after a REST save.
				if ( is_null( $sanitized ) || $sanitized === $default ) {
					delete_user_meta( $user_id, wp_slash( $meta_key ) );
				} elseif ( $sanitized !== $current ) {
					update_user_meta( $user_id, wp_slash( $meta_key ), wp_slash( $value ) );
				}
			} elseif ( isset( $sanitized ) && $sanitized !== $default ) {
				add_user_meta( $user_id, wp_slash( $meta_key ), wp_slash( $value ), true );
			}
		}
	}
}
