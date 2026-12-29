<?php
/**
 * Plugin setup.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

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
