<?php
/**
 * Plugin setup.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Post;
use WP_REST_Post_Meta_Fields;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin setup.
 */
class Setup {
	use Singleton;

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// Allow the registration of meta fields and columns. On every request: the meta definition screen reads the
		// registered meta over the REST API, and core's allow list would otherwise remove the 'field' and 'column' args.
		remove_filter( 'register_meta_args', '_wp_register_meta_args_allowed_list' );
		add_filter( 'register_meta_args', [ $this, 'allow_custom_meta_args' ], 10, 2 );

		// Keeps the block editor's save from failing on meta the user can't edit.
		add_action( 'rest_api_init', [ $this, 'init_rest_post_types' ] );
	}

	/**
	 * Hooks into the REST requests that save a post, of every post type in the REST API.
	 */
	public function init_rest_post_types(): void {
		foreach ( get_post_types( [ 'show_in_rest' => true ] ) as $post_type ) {
			add_action( "rest_insert_{$post_type}", [ $this, 'skip_unchanged_meta' ], 10, 2 );
		}
	}

	/**
	 * Leaves out the post meta that a REST request sends back unchanged for a key the user can't edit.
	 *
	 * The block editor sends every meta key once one of them is edited, and core refuses the save if the user can't
	 * edit one that has no stored value. Core writes the meta of the request after this action.
	 *
	 * @param WP_Post         $post    The post being saved.
	 * @param WP_REST_Request $request The request.
	 */
	public function skip_unchanged_meta( WP_Post $post, WP_REST_Request $request ): void {
		$meta = $request['meta'];

		if ( empty( $meta ) || ! is_array( $meta ) ) {
			return;
		}

		// The values as the editor got them.
		$current = ( new WP_REST_Post_Meta_Fields( $post->post_type ) )->get_value( $post->ID, $request );
		$keys    = array_merge( get_registered_meta_keys( 'post' ), get_registered_meta_keys( 'post', $post->post_type ) );

		foreach ( $keys as $key => $args ) {
			$key  = (string) $key; // A numeric meta key is an integer array key.
			$name = $args['show_in_rest']['name'] ?? $key;

			if ( ! array_key_exists( $name, $meta ) || current_user_can( 'edit_post_meta', $post->ID, $key ) ) {
				continue;
			}

			if ( wp_json_encode( $meta[ $name ] ) === wp_json_encode( $current[ $name ] ?? null ) ) {
				// Compared as JSON, where i.e. the numbers 1 and 1.0 are the same.
				unset( $meta[ $name ] );
			}
		}

		$request['meta'] = $meta;
	}

	/**
	 * Allow the registration of custom meta arguments.
	 *
	 * @param array $args The registration meta arguments.
	 * @param array $defaults The default allowed arguments.
	 *
	 * @return array The possibly expanded list of allowed meta arguments.
	 */
	public function allow_custom_meta_args( array $args, array $defaults ): array {
		// If a valid meta field is found, allow it.
		if ( Utils::has_field( $args ) ) {
			$defaults = wp_parse_args( $defaults, [ 'field' => null ] );
		}

		// If a valid meta column is found, allow it.
		if ( Utils::has_column( $args ) ) {
			$defaults = wp_parse_args( $defaults, [ 'column' => null ] );
		}

		return array_intersect_key( $args, $defaults );
	}
}
