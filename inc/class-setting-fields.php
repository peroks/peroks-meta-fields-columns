<?php
/**
 * Handle and render setting (option) fields.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_Screen;

defined( 'ABSPATH' ) || exit;

/**
 * Handle and render setting (option) fields.
 */
class Setting_Fields extends Base_Fields {
	use Singleton;

	/**
	 * The setting object type.
	 */
	const OBJECT_TYPE = 'setting';

	/**
	 * The current screen object.
	 *
	 * @var WP_Screen The current screen.
	 */
	public WP_Screen $screen;

	/**
	 * Constructor.
	 */
	protected function __construct() {
		// Initialize setting fields.
		add_action( 'current_screen', [ $this, 'init' ], 5 );
	}

	/**
	 * Registers a setting section.
	 *
	 * This is a convenience wrapper for the WordPress add_settings_section() function.
	 * It allows registering sections before admin_init.
	 *
	 * @param string $page The setting page slug.
	 * @param string $section_key The section key.
	 * @param array  $section_args The section arguments keyed by: label, description, priority.
	 *
	 * @return string The section key.
	 */
	public static function register_section( string $page, string $section_key, array $section_args ): string {
		$args = wp_parse_args( $section_args, [
			'label'       => __( 'Settings', 'peroks-meta-fields-columns' ),
			'description' => '',
			'priority'    => 10,
		] );

		// Add the setting section on admin_init with the given priority.
		add_action( 'admin_init', function () use ( $page, $section_key, $args ) {
			// Like Render::section() for the other sections: only the label and description can be changed, the order is
			// already set by the hook priority.
			$args = (array) apply_filters( 'peroks_meta_fields_columns/section_args', $args, $section_key );

			add_settings_section( $section_key, esc_html( $args['label'] ?? '' ), function () use ( $args ) {
				if ( ! empty( $args['description'] ) ) {
					printf( '<p class="peroks-meta-fields-columns-field__description description">%s</p>',
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses().
						Utils::kses_description( Utils::get_description( $args ) )
					);
				}
			}, $page );
		}, $args['priority'] );

		return $section_key;
	}

	/**
	 * Renders a single setting field.
	 *
	 * @param string $key The setting key.
	 * @param array  $args The setting args.
	 */
	public static function render_field( string $key, array $args ): string {
		// Get the current setting (option) value or the registered default value.
		$value = get_option( $key );

		// Lets each field type's control adjust its own rendering for this context.
		$args['field']['context'] = 'edit_setting';

		// Render field and description.
		$output   = [];
		$output[] = Render::field_control( $key, $value, $args );
		$output[] = Render::field_description( $key, $args );

		$markup     = join( "\n", array_filter( $output ) );
		$field_type = Utils::get_field_type( $args );

		return apply_filters( 'peroks_meta_fields_columns/setting/render_field', $markup, $field_type, $key, $args );
	}

	/**
	 * Initialize setting fields.
	 *
	 * @param WP_Screen $screen The current screen.
	 */
	public function init( WP_Screen $screen ): void {
		$settings = get_registered_settings();

		if ( empty( $settings ) ) {
			return;
		}

		$this->screen = $screen;
		$this->fields = array_filter( $settings, [ static::class, 'has_field_type' ] );

		// Sort fields by priority.
		uasort( $this->fields, function ( array $a, array $b ): int {
			return ( $a['field']['priority'] ?? 10 ) <=> ( $b['field']['priority'] ?? 10 );
		} );

		// Initialize setting fields.
		if ( $this->fields ) {
			$this->fields = static::resolve_bindings( $this->fields );
			add_action( 'current_screen', [ $this, 'init_fields' ] );
		}
	}

	/**
	 * Initialize an array of setting fields.
	 */
	public function init_fields(): void {
		// Initialize fields.
		array_walk( $this->fields, function ( array $field, int|string $key ) {
			$key = (string) $key; // A numeric option name is an integer array key.
			$this->init_field( $key, $field );
		} );
	}

	/**
	 * Initialize a single setting field.
	 *
	 * @param string $key The setting key (option name).
	 * @param array  $args The setting arguments.
	 */
	public function init_field( string $key, array $args ): void {
		$section = Utils::get_field_section( $args );
		$label   = Utils::get_label( $args );
		$control = function () use ( $key, $args ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where the markup is built, see Render.
			echo static::render_field( $key, $args );
		};

		add_settings_field( $key, esc_html( $label ), $control, $args['group'], $section, [
			'label_for' => Utils::get_field_control_id( $key ),
			'class'     => Utils::get_field_class( Utils::get_field_type( $args ) ),
		] );

		// Settings forms are saved on the options.php screen.
		if ( 'options' === $this->screen->id ) {
			// Prepare only the submitted value: core can run the filter again on the result, and other code can
			// write the option.
			$prepare = function ( mixed $value, string $option, mixed $original ) use ( $key, $args ): mixed {
				// Read like options.php does, which checks the nonce. Only compared here, never stored.
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
				$submitted = wp_unslash( $_POST[ $key ] ?? null );
				$submitted = is_string( $submitted ) ? trim( $submitted ) : $submitted;

				// $original is the value core was asked to save, before any filter, not the stored one.
				return $original === $submitted ? static::prepare_value( $value, $key, $args ) : $value;
			};

			// Before the sanitize_callback, which is added with the default priority.
			add_filter( "sanitize_option_{$key}", $prepare, 5, 3 );
		}
	}

	/**
	 * Converts, validates and sanitizes a submitted setting value before it's stored, like the block editor and REST do.
	 *
	 * An empty value (null) becomes the registered default. An invalid value keeps the current one and adds a settings
	 * error, like core's sanitize_option() does.
	 *
	 * @param mixed  $value The submitted value.
	 * @param string $key The setting key (option name).
	 * @param array  $args The setting arguments.
	 *
	 * @return mixed The value to store.
	 */
	protected static function prepare_value( mixed $value, string $key, array $args ): mixed {
		// An unticked checkbox, toggle or multibox isn't submitted, like on the term and user screens.
		$value = match ( Utils::get_field_type( $args ) ) {
			'checkbox',
			'toggle'    => $value ?? false,
			'multibox'  => $value ?? [],
			default     => $value,
		};

		$value = Sanitizer::prepare( $value, $args );

		if ( ! is_wp_error( $value ) ) {
			return $value ?? $args['default'] ?? null;
		}

		$label   = Utils::get_label( $args ) ?: $key;
		$message = sprintf(
			/* translators: %s: The label of a setting field. */
			__( 'The value of “%s” is not valid, so it was not saved.', 'peroks-meta-fields-columns' ),
			$label
		);

		// Core prints the message of a settings error as HTML.
		add_settings_error( $key, "invalid_{$key}", esc_html( $message ) );

		// An option that was never saved stays empty. Without a default of its own, get_option() would return false.
		return get_option( $key, $args['default'] ?? '' );
	}
}
