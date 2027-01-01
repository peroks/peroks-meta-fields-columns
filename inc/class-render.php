<?php
/**
 * Render meta and settings sections, labels, descriptions and controls on admin pages.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

use WP_HTML_Tag_Processor;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Render meta and settings sections, labels, descriptions and controls on admin pages.
 */
class Render {

	/**
	 * Renders a section.
	 *
	 * @param string $section_key The section key.
	 * @param array  $section_args The section args.
	 *
	 * @return string The rendered section markup.
	 */
	public static function section( string $section_key, array $section_args ): string {
		$section_args = apply_filters( 'peroks_meta_fields_columns/section_args', $section_args, $section_key );
		$output       = [];

		if ( ! empty( $section_args['label'] ) ) {
			$output[] = sprintf( '<h2 class="peroks-meta-fields-columns-section__label">%s</h2>',
				esc_html( $section_args['label'] )
			);
		}

		if ( ! empty( $section_args['description'] ) ) {
			$output[] = sprintf( '<p class="peroks-meta-fields-columns-section__description description">%s</p>',
				Utils::kses_description( Utils::get_description( $section_args ) )
			);
		}

		$markup = join( "\n", array_filter( $output ) );
		return apply_filters( 'peroks_meta_fields_columns/render_section', $markup, $section_key, $section_args );
	}

	/**
	 * Renders a field label.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered field label markup.
	 */
	public static function field_label( string $key, array $args ): string {
		$label  = Utils::get_label( $args );
		$result = '';

		if ( $label ) {
			$result = sprintf( '<label for="%s" class="peroks-meta-fields-columns-field__label">%s</label>',
				esc_attr( Utils::get_field_control_id( $key ) ),
				esc_html( $label ),
			);
		}

		return apply_filters( 'peroks_meta_fields_columns/render_field_label', $result, $key, $args );
	}

	/**
	 * Renders a field description.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered field description markup.
	 */
	public static function field_description( string $key, array $args ): string {
		$description = Utils::get_description( $args );
		$result      = '';

		if ( $description ) {
			$result = sprintf( '<p id="%s" class="peroks-meta-fields-columns-field__description description">%s</p>',
				esc_attr( Utils::get_field_description_id( $key, $args ) ),
				Utils::kses_description( $description ),
			);
		}

		return apply_filters( 'peroks_meta_fields_columns/render_field_description', $result, $key, $args );
	}

	/**
	 * Gets the supported field controls keyed by field type.
	 *
	 * A field control's optional 'enqueue_control' callback enqueues the scripts and
	 * styles the control needs. It is called when the control is rendered, so the
	 * assets only load on admin pages with that field type, like the assets of a block.
	 * Built-in and custom controls work the same way: each loads what it needs, i.e.
	 * scripts and styles built from `src/classic/`, and WordPress assets such
	 * as the media library. A control whose script listens to the bindings lists the
	 * `peroks-meta-fields-columns-classic` script as a dependency, which is registered before
	 * the callback runs, see register_assets().
	 *
	 * A field control's optional 'get_schema' callback returns a fragment of core's
	 * REST schema for the field's value, given the meta or setting args, i.e. the items
	 * of an array or the format of a string. The screens validate a value by it, and the plugin's
	 * sanitize callback converts and sanitizes by it. A registered show_in_rest schema
	 * wins over it, but gets its format when it has none. The registered type always wins.
	 *
	 * @return array The supported field control keyed by field type.
	 */
	public static function get_field_controls(): array {
		return apply_filters( 'peroks_meta_fields_columns/field_controls', [
			'text'             => [
				'name'           => __( 'Text', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'text_control' ],
				'get_schema'     => [ Schema::class, 'for_text' ],
			],
			'tel'              => [
				'name'           => __( 'Phone', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'tel_control' ],
				'get_schema'     => [ Schema::class, 'for_text' ],
			],
			'email'            => [
				'name'           => __( 'Email', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'email_control' ],
				'get_schema'     => [ Schema::class, 'for_email' ],
			],
			'url'              => [
				'name'           => __( 'URL', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'url_control' ],
				'get_schema'     => [ Schema::class, 'for_url' ],
			],
			'password'         => [
				'name'            => __( 'Password', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'password_enqueue' ],
				'render_control'  => [ static::class, 'password_control' ],
				'get_schema'      => [ Schema::class, 'for_password' ],
			],
			'number'           => [
				'name'           => __( 'Number', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'number_control' ],
				'get_schema'     => [ Schema::class, 'for_number' ],
			],
			'color'            => [
				'name'            => __( 'Color picker', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'color_enqueue' ],
				'render_control'  => [ static::class, 'color_control' ],
				'get_schema'      => [ Schema::class, 'for_color' ],
			],
			'color-palette'    => [
				'name'            => __( 'Color palette', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'palette_enqueue' ],
				'render_control'  => [ static::class, 'palette_control' ],
				'get_schema'      => [ Schema::class, 'for_palette' ],
			],
			'gradient-palette' => [
				'name'            => __( 'Gradient palette', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'palette_enqueue' ],
				'render_control'  => [ static::class, 'palette_control' ],
				'get_schema'      => [ Schema::class, 'for_palette' ],
			],
			'datetime'         => [
				'name'           => __( 'Date and time', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'datetime_control' ],
				'get_schema'     => [ Schema::class, 'for_datetime' ],
			],
			'date'             => [
				'name'           => __( 'Date', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'date_control' ],
				'get_schema'     => [ Schema::class, 'for_date' ],
			],
			'time'             => [
				'name'           => __( 'Time', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'time_control' ],
				'get_schema'     => [ Schema::class, 'for_time' ],
			],
			'checkbox'         => [
				'name'            => __( 'Checkbox', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'checkbox_enqueue' ],
				'render_control'  => [ static::class, 'checkbox_control' ],
				'get_schema'      => [ Schema::class, 'for_text' ],
			],
			'toggle'           => [
				'name'            => __( 'Toggle', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'toggle_enqueue' ],
				'render_control'  => [ static::class, 'checkbox_control' ],
				'get_schema'      => [ Schema::class, 'for_text' ],
			],
			'multibox'         => [
				'name'            => __( 'Multibox', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'multibox_enqueue' ],
				'render_control'  => [ static::class, 'multibox_control' ],
				'get_schema'      => [ Schema::class, 'for_multibox' ],
			],
			'radio'            => [
				'name'            => __( 'Radio buttons', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'radio_enqueue' ],
				'render_control'  => [ static::class, 'radio_control' ],
				'get_schema'      => [ Schema::class, 'for_text' ],
			],
			'dropdown'         => [
				'name'           => __( 'Dropdown', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'dropdown_control' ],
				'get_schema'     => [ Schema::class, 'for_text' ],
			],
			'post-selector'    => [
				'name'           => __( 'Post selector', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'post_selector_control' ],
				'get_schema'     => [ Schema::class, 'for_post' ],
			],
			'post-picker'      => [
				'name'            => __( 'Post picker', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'post_picker_enqueue' ],
				'render_control'  => [ static::class, 'post_picker_control' ],
				'get_schema'      => [ Schema::class, 'for_post' ],
			],
			'textarea'         => [
				'name'           => __( 'Textarea', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'textarea_control' ],
				'get_schema'     => [ Schema::class, 'for_textarea' ],
			],
			'richtext'         => [
				'name'            => __( 'Rich text', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'richtext_enqueue' ],
				'render_control'  => [ static::class, 'richtext_control' ],
				'get_schema'      => [ Schema::class, 'for_richtext' ],
			],
			'list'             => [
				'name'           => __( 'List', 'peroks-meta-fields-columns' ),
				'render_control' => [ static::class, 'list_control' ],
				'get_schema'     => [ Schema::class, 'for_list' ],
			],
			'media'            => [
				'name'            => __( 'Media', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'media_enqueue' ],
				'render_control'  => [ static::class, 'media_control' ],
				'get_schema'      => [ Schema::class, 'for_media' ],
				'bindings'        => [ 'focalpoint' ],
			],
			'focalpoint'       => [
				'name'            => __( 'Focal point', 'peroks-meta-fields-columns' ),
				'enqueue_control' => [ static::class, 'focalpoint_enqueue' ],
				'render_control'  => [ static::class, 'focalpoint_control' ],
				'get_schema'      => [ Schema::class, 'for_focalpoint' ],
				'bindings'        => [ 'media' ],
			],
		] );
	}

	/**
	 * Registers the shared classic plumbing script, `peroks-meta-fields-columns-classic`.
	 *
	 * It holds the code the classic field controls share at runtime and that must exist
	 * only once per page, i.e. the field bindings (see src/classic/index.js). It's never
	 * enqueued: the controls that need it, built-in or custom, list it as a dependency in
	 * their 'enqueue_control' callback (see get_field_controls()). Every control enqueues
	 * its own script and style there, so this is the only classic asset registered
	 * centrally. It's registered when a classic control renders, before its
	 * 'enqueue_control' callback runs (see field_control()), so it can be called again
	 * for every control.
	 */
	public static function register_assets(): void {
		$asset_path = Plugin::path( 'build/classic/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle = 'peroks-meta-fields-columns-classic';
			$script = Plugin::url( 'build/classic/index.js' );
			$asset  = require $asset_path;
			$deps   = array_merge( $asset['dependencies'], [ 'jquery' ] );

			wp_register_script( $handle, $script, $deps, $asset['version'], [ 'strategy' => 'defer' ] );

			// This script is registered manually rather than through block registration, which
			// would set up its translations.
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a field control based on its type.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or setting value or the registered default value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered field control markup.
	 */
	public static function field_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );

		// Only the field args are filtered, and the field type is always the registered one.
		$args['field']         = (array) apply_filters( 'peroks_meta_fields_columns/field_control_args', $args['field'] ?? [], $field_type, $key, $value, $args );
		$args['field']['type'] = $field_type;

		$controls = static::get_field_controls();
		$enqueue  = $controls[ $field_type ]['enqueue_control'] ?? null;
		$render   = $controls[ $field_type ]['render_control'] ?? null;
		$markup   = '';

		// Enqueued in the page body, the styles print as late styles and the scripts in the footer.
		if ( is_callable( $enqueue ) ) {
			static::register_assets();
			call_user_func( $enqueue, $key, $args );
		}

		if ( is_callable( $render ) ) {
			$markup = call_user_func( $render, $key, $value, $args );
		}

		return apply_filters( 'peroks_meta_fields_columns/render_field_control', $markup, $field_type, $key, $value, $args );
	}

	/**
	 * Renders a text control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 * @param string $input_type The input type.
	 *
	 * @return string The rendered control markup.
	 */
	public static function text_control( string $key, mixed $value, array $args, string $input_type = 'text' ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'type'             => $input_type,
			'name'             => $key,
			'value'            => Convert::to_string( $value, Utils::get_field_separator( $args ) ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<input %s>', Convert::to_attributes( $attributes ) );

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a telephone control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function tel_control( string $key, mixed $value, array $args ): string {
		return static::text_control( $key, $value, $args, 'tel' );
	}

	/**
	 * Renders an email control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function email_control( string $key, mixed $value, array $args ): string {
		return static::text_control( $key, $value, $args, 'email' );
	}

	/**
	 * Renders a url control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function url_control( string $key, mixed $value, array $args ): string {
		$args['field']['attributes']['class'] ??= 'large-text';
		return static::text_control( $key, $value, $args, 'url' );
	}

	/**
	 * Enqueues the assets of a password control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function password_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/password-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-password';
			$style_url  = Plugin::url( 'build/classic/password-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/password-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'jquery' ] );

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a password control.
	 *
	 * The input comes with a button showing and hiding the password, like the one on the WordPress login screen.
	 * The button is hidden without JS (`hide-if-no-js`).
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function password_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'type'             => 'password',
			'name'             => $key,
			'value'            => Convert::to_string( $value, Utils::get_field_separator( $args ) ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );

		// The value is printed apart: to_attributes() doesn't encode its HTML entities again, so the next save would
		// change the password. htmlspecialchars() encodes every & and both quotes.
		$password = strval( $attributes['value'] ?? '' );
		unset( $attributes['value'] );

		$result = sprintf( '
			<span class="password-field-control-wrapper">
				<input %s value="%s">
				<button type="button" class="button wp-hide-pw hide-if-no-js" aria-label="%s">
					<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				</button>
			</span>',
			Convert::to_attributes( $attributes ),
			htmlspecialchars( $password, ENT_QUOTES ),
			esc_attr__( 'Show password', 'peroks-meta-fields-columns' )
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a number control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function number_control( string $key, mixed $value, array $args ): string {
		$args['field']['attributes']['class'] ??= 'small-text';
		return static::text_control( $key, $value, $args, 'number' );
	}

	/**
	 * Enqueues the assets of a color picker control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function color_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/color-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-color';
			$style_url  = Plugin::url( 'build/classic/color-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/color-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'jquery', 'wp-color-picker' ] );

			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_style( $handle, $style_url, [ 'wp-color-picker' ], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a color picker control.
	 *
	 * Like the block editor's, the picker has an opacity slider, and the color is stored as #rrggbbaa below full
	 * opacity, see Utils::has_color_alpha(). The `enableAlpha` attribute isn't an HTML attribute, the script reads
	 * `data-enable-alpha`.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function color_control( string $key, mixed $value, array $args ): string {
		if ( Utils::has_color_alpha( $args ) ) {
			$args['field']['attributes']['data-enable-alpha'] = '1';
		}

		unset( $args['field']['attributes']['enableAlpha'] );
		return static::text_control( $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a color or gradient palette control.
	 *
	 * The palette looks like the block editor's: it uses core's stylesheet, without core's script.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function palette_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/palette-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-palette';
			$style_url  = Plugin::url( 'build/classic/palette-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/palette-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'jquery' ] );

			wp_enqueue_style( 'wp-components' );
			wp_enqueue_style( $handle, $style_url, [ 'wp-components' ], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a color or gradient palette control: the presets of the theme to pick from, and a hidden input with the
	 * slug of the picked one.
	 *
	 * The script draws the palette from the `data-presets`, see Utils::get_presets(). The value is a slug, an empty
	 * string for none.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function palette_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
			'data-kind'        => 'gradient-palette' === $field_type ? 'gradient' : 'color',
			'data-label'       => Utils::get_label( $args ),
			'data-presets'     => wp_json_encode( Utils::get_presets( $args ) ),
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );

		$result = sprintf( '<div %s><input type="hidden" name="%s" value="%s"></div>',
			Convert::to_attributes( $attributes ),
			esc_attr( $key ),
			esc_attr( Convert::to_string( $value ) )
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a datetime-local control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function datetime_control( string $key, mixed $value, array $args ): string {
		return static::text_control( $key, Convert::to_datetime( $value ), $args, 'datetime-local' );
	}

	/**
	 * Renders a date control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function date_control( string $key, mixed $value, array $args ): string {
		return static::text_control( $key, Convert::to_date( $value ), $args, 'date' );
	}

	/**
	 * Renders a time control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function time_control( string $key, mixed $value, array $args ): string {
		return static::text_control( $key, Convert::to_time( $value ), $args, 'time' );
	}

	/**
	 * Enqueues the assets of a checkbox control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function checkbox_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/checkbox-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle    = 'peroks-meta-fields-columns-classic-checkbox';
			$style_url = Plugin::url( 'build/classic/checkbox-field-control/index.css' );
			$asset     = require $asset_path;

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
		}
	}

	/**
	 * Enqueues the assets of a toggle control, rendered by checkbox_control().
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function toggle_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/toggle-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle    = 'peroks-meta-fields-columns-classic-toggle';
			$style_url = Plugin::url( 'build/classic/toggle-field-control/index.css' );
			$asset     = require $asset_path;

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
		}
	}

	/**
	 * Renders a checkbox control, or a toggle: the same checkbox, with the role of a switch.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function checkbox_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args ),
			'type'             => 'checkbox',
			'name'             => $key,
			'value'            => '1',
			'role'             => 'toggle' === $field_type ? 'switch' : '',
			'checked'          => rest_sanitize_boolean( $value ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<input %s>', Convert::to_attributes( $attributes ) );

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a multibox control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function multibox_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/multibox-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle    = 'peroks-meta-fields-columns-classic-multibox';
			$style_url = Plugin::url( 'build/classic/multibox-field-control/index.css' );
			$asset     = require $asset_path;

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
		}
	}

	/**
	 * Renders a multibox control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function multibox_control( string $key, mixed $value, array $args ): string {
		if ( empty( $args['field']['options'] ) ) {
			return '';
		}

		// Get the value as an array. A never saved setting without a default is false, which matches an option 0.
		$field_value = false === $value ? [] : Convert::to_array( $value, Utils::get_field_separator( $args ) );

		// Render a checkbox for each option.
		$items = array_map( function ( array $option ) use ( $key, $field_value ): string {
			$attrs = [
				'type'    => 'checkbox',
				'name'    => $key . '[]',
				'value'   => $option['value'],
				// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Values may differ in type, i.e. 1 and '1'.
				'checked' => in_array( $option['value'], $field_value ),
			];
			return sprintf( '<p><label><input %s>%s</label></p>',
				Convert::to_attributes( $attrs ),
				esc_html( $option['label'] ),
			);
		}, Utils::get_field_options( $args ) );

		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<div %s>%s</div>', Convert::to_attributes( $attributes ), join( "\n", $items ) );

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a radio control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function radio_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/radio-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle    = 'peroks-meta-fields-columns-classic-radio';
			$style_url = Plugin::url( 'build/classic/radio-field-control/index.css' );
			$asset     = require $asset_path;

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
		}
	}

	/**
	 * Renders a radio buttons control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function radio_control( string $key, mixed $value, array $args ): string {
		if ( empty( $args['field']['options'] ) ) {
			return '';
		}

		// Get the value as a string.
		$field_value = Convert::to_string( $value, Utils::get_field_separator( $args ) );

		// Render a radio button for each option.
		$items = array_map( function ( array $option ) use ( $key, $field_value ): string {
			$attrs = [
				'type'    => 'radio',
				'name'    => $key,
				'value'   => $option['value'],
				// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Values may differ in type, i.e. 1 and '1'.
				'checked' => $option['value'] == $field_value,
			];
			return sprintf( '<p><label><input %s>%s</label></p>',
				Convert::to_attributes( $attrs ),
				esc_html( $option['label'] ),
			);
		}, Utils::get_field_options( $args ) );

		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<div %s>%s</div>', Convert::to_attributes( $attributes ), join( "\n", $items ) );

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a dropdown control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function dropdown_control( string $key, mixed $value, array $args ): string {
		if ( empty( $args['field']['options'] ) ) {
			return '';
		}

		// Get the value as a string.
		$field_value = Convert::to_string( $value, Utils::get_field_separator( $args ) );

		// Render an option tag for each option.
		$items = array_map( function ( array $option ) use ( $field_value ): string {
			$attrs = [
				'value'    => $option['value'],
				// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Values may differ in type, i.e. 1 and '1'.
				'selected' => $option['value'] == $field_value,
			];
			return sprintf( '<option %s>%s</option>',
				Convert::to_attributes( $attrs ),
				esc_html( $option['label'] ),
			);
		}, Utils::get_field_options( $args ) );

		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'name'             => $key,
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<select %s>%s</select>', Convert::to_attributes( $attributes ), join( "\n", $items ) );

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a post selector control using wp_dropdown_pages().
	 *
	 * The arguments of wp_dropdown_pages() are the field's attributes, i.e. these, all optional:
	 * - post_type          (string)  Post type to query. Default: current screen post type, or 'page'.
	 * - depth              (int)     Max nesting depth. Default 0 (no limit).
	 * - child_of           (int)     Return only children of this post ID. Default 0.
	 * - show_option_none   (string)  Label for the "none" option. Default '— Select —'.
	 * - show_option_no_change (string) Label for a "no change" option. Default ''.
	 * - option_none_value  (string)  Value when "none" is selected. Default '0'.
	 * - post_status, exclude, sort_column, sort_order: like the block editor, see DEVELOPERS.md.
	 *
	 * The attribute aria-describedby isn't an argument of wp_dropdown_pages(): it is set on the select tag afterwards,
	 * by default the ID of the field's description.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function post_selector_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );

		$screen        = get_current_screen();
		$has_post_type = $screen && 'post' === $screen->base && $screen->post_type;

		// Allow the attributes to set safe wp_dropdown_pages() args, then force-set
		// structural args that must not be overridden by them.
		$post_selector_args = wp_parse_args( $attributes, [
			'post_type'             => $has_post_type ? $screen->post_type : 'page',
			'show_option_none'      => __( '— Select —', 'peroks-meta-fields-columns' ),
			'option_none_value'     => '0',
			'depth'                 => 0,
			'child_of'              => 0,
			'show_option_no_change' => '',
		] );

		// Force-set structural args that must not be overridden by the attributes.
		$post_selector_args['echo']     = 0;
		$post_selector_args['name']     = $key;
		$post_selector_args['id']       = $attributes['id'];
		$post_selector_args['class']    = $attributes['class'];
		$post_selector_args['selected'] = absint( $value );

		// get_pages() doesn't check read access to posts of a private status it is asked for, so list only the ones the
		// user can read, i.e. for a profile field, which anyone with the read capability sees.
		$can_read = static fn( array $pages ): array => array_filter( $pages, static fn( WP_Post $page ): bool => current_user_can( 'read_post', $page->ID ) );

		add_filter( 'get_pages', $can_read );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the output of wp_dropdown_pages().
		$result = wp_dropdown_pages( $post_selector_args );
		remove_filter( 'get_pages', $can_read );

		// wp_dropdown_pages() returns an empty string when no posts are found. This control
		// doesn't expose data-context on its primary path, as it has no consumer there;
		// the fallback below has it.
		if ( empty( $result ) ) {
			$result = sprintf( '
				<select name="%s" id="%s" class="%s" data-context="%s" disabled>
					<option value="">%s</option>
				</select>',
				esc_attr( $post_selector_args['name'] ),
				esc_attr( $post_selector_args['id'] ),
				esc_attr( $post_selector_args['class'] ),
				esc_attr( $args['field']['context'] ?? '' ),
				esc_html__( 'No posts found', 'peroks-meta-fields-columns' )
			);
		}

		// Set aria-describedby on the select tag, whichever path made it.
		if ( ! empty( $attributes['aria-describedby'] ) ) {
			$tags = new WP_HTML_Tag_Processor( $result );

			if ( $tags->next_tag( 'select' ) ) {
				$tags->set_attribute( 'aria-describedby', $attributes['aria-describedby'] );
				$result = $tags->get_updated_html();
			}
		}

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a post picker control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function post_picker_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/post-picker-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-post-picker';
			$style_url  = Plugin::url( 'build/classic/post-picker-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/post-picker-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'jquery' ] );

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a post picker control: a search box for the title of the selected post, and a hidden input with its ID.
	 *
	 * The script searches the posts of the `post_type` attribute (default: the screen's post type, or 'post') as the
	 * author types. The value is a post ID, `0` for none. The `placeholder` attribute is the one of the search box.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function post_picker_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$field_args = $args['field'] ?? [];
		$attributes = $field_args['attributes'] ?? [];
		$screen     = get_current_screen();
		$post_type  = ( $attributes['post_type'] ?? $screen?->post_type ) ?: 'post';
		$post_id    = absint( $value );
		unset( $attributes['class'], $attributes['post_type'] );

		// The title of the selected post, or its ID if there is none or the user can't read it. It's decoded, like the title
		// in the search results.
		$title = '';

		if ( $post_id ) {
			$title = current_user_can( 'read_post', $post_id ) ? html_entity_decode( get_the_title( $post_id ), ENT_QUOTES ) : '';
			$title = $title ?: "#$post_id";
		}

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'regular-text' ),
			'type'             => 'text',
			'value'            => $title,
			'placeholder'      => __( 'Search…', 'peroks-meta-fields-columns' ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );

		$wrapper_attributes = [
			'class'          => 'post-picker-field-control-wrapper',
			'data-post-type' => $post_type,
			'data-context'   => $field_args['context'] ?? '',
		];

		$result = sprintf( '<div %s><input %s><input type="hidden" name="%s" value="%d"></div>',
			Convert::to_attributes( $wrapper_attributes ),
			Convert::to_attributes( $attributes ),
			esc_attr( $key ),
			$post_id
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a textarea control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function textarea_control( string $key, mixed $value, array $args ): string {
		$field_value = Convert::to_string( $value, Utils::get_field_separator( $args ) );
		$field_type  = Utils::get_field_type( $args );
		$attributes  = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'large-text' ),
			'name'             => $key,
			'rows'             => 5,
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<textarea %s>%s</textarea>',
			Convert::to_attributes( $attributes ),
			esc_textarea( $field_value )
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a richtext control.
	 *
	 * Nothing on the term "Add new term" form, which displays a plain textarea
	 * (see richtext_control()).
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function richtext_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/richtext-field-control/index.asset.php' );

		if ( 'add_term' !== ( $args['field']['context'] ?? '' ) && file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-richtext';
			$script_url = Plugin::url( 'build/classic/richtext-field-control/index.js' );
			$asset      = require $asset_path;

			// The script initializes the classic editor with wp.editor.initialize(), with an Add Media button.
			wp_enqueue_editor();
			wp_enqueue_media();

			wp_enqueue_script( $handle, $script_url, $asset['dependencies'], $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a richtext control.
	 *
	 * Renders a plain textarea; the classic editor (TinyMCE + Quicktags) is initialized
	 * client-side via wp.editor.initialize(), reading the toolbar/plugin list from data
	 * attributes always resolved here regardless of render context. `data-context` (a
	 * normal filterable attribute, like on every control) is the classic-admin JS
	 * module's sole signal for whether to enhance the control at all — it opts out only
	 * for "add_term" (see Term_Fields::render_add_term_field()). A consumer's own
	 * attributes filter can defeat that opt-out by removing it. The plugin doesn't guard
	 * against that, see "Rich text" in DEVELOPERS.md.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function richtext_control( string $key, mixed $value, array $args ): string {
		$field_value = Convert::to_string( $value, Utils::get_field_separator( $args ) );
		$field_type  = Utils::get_field_type( $args );
		$control_id  = Utils::get_field_control_id( $key );
		$attributes  = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$defaults = [
			'id'               => $control_id,
			'class'            => Utils::get_field_control_class( $args, 'large-text' ),
			'name'             => $key,
			'rows'             => 10,
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		];

		$toolbar = $args['field']['toolbar'] ?? [];
		$plugins = $args['field']['plugins'] ?? [];

		// Resolved via WordPress's own filters (rather than a hardcoded copy) so a
		// site's `teeny_mce_buttons`/`teeny_mce_plugins` customizations apply here too.
		// Each resolves independently, so overriding one via the `toolbar`/`plugins`
		// field args doesn't lose the other's teeny default.
		if ( empty( $toolbar ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
			$toolbar = apply_filters( 'teeny_mce_buttons', [
				'bold',
				'italic',
				'underline',
				'blockquote',
				'strikethrough',
				'bullist',
				'numlist',
				'alignleft',
				'aligncenter',
				'alignright',
				'undo',
				'redo',
				'link',
				'fullscreen',
			], $control_id );
		}

		if ( empty( $plugins ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
			$plugins = apply_filters( 'teeny_mce_plugins', [
				'colorpicker',
				'lists',
				'fullscreen',
				'image',
				'wordpress',
				'wpeditimage',
				'wplink',
			], $control_id );
		}

		$defaults['data-toolbar'] = join( ',', $toolbar );
		$defaults['data-plugins'] = join( ',', $plugins );

		$attributes = wp_parse_args( $attributes, $defaults );
		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );

		$result = sprintf( '<textarea %s>%s</textarea>',
			Convert::to_attributes( $attributes ),
			esc_textarea( $field_value )
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Renders a list control.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function list_control( string $key, mixed $value, array $args ): string {
		$field_value = Convert::to_string( $value, Utils::get_field_separator( $args ) );
		$field_type  = Utils::get_field_type( $args );
		$attributes  = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args, 'large-text' ),
			'name'             => $key,
			'rows'             => 5,
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '<textarea %s>%s</textarea>',
			Convert::to_attributes( $attributes ),
			esc_textarea( $field_value )
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a media control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function media_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/media-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-media';
			$style_url  = Plugin::url( 'build/classic/media-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/media-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'jquery' ] );

			// The script selects the media in the media library.
			wp_enqueue_media();
			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a media control, an image and/or video picker.
	 *
	 * The value is an attachment ID, or, for a string meta type, an external URL, entered with an "Insert from URL"
	 * button. The control's root element carries the URL of the media in `data-url`, so a bound focal point control
	 * can display the same media, and `data-empty`, the value of an empty control: `0` for an integer meta type,
	 * otherwise an empty string. A control with a bound focal point doesn't display the media, since the focal point
	 * control does.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function media_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		$accept     = $attributes['accept'] ?? 'image/*,video/*';
		$size       = $attributes['data-size'] ?? 'large';
		$empty      = 'integer' === ( $args['type'] ?? '' ) ? '0' : '';
		$media      = Convert::to_media( $value );
		$url        = $media;
		$name       = '';
		unset( $attributes['accept'], $attributes['class'] );

		if ( ctype_digit( $media ) ) {
			$url  = wp_get_attachment_image_url( absint( $media ), $size ) ?: wp_get_attachment_url( absint( $media ) ) ?: '';
			$name = wp_basename( (string) get_attached_file( absint( $media ) ) );
		} elseif ( $media ) {
			$name = rawurldecode( wp_basename( (string) wp_parse_url( $media, PHP_URL_PATH ) ) );
		}

		// Only a media field with a string meta type can store an external URL instead of an attachment ID, like in the editor.
		$url_button = '';
		$url_row    = '';

		if ( 'media' === $field_type && 'string' === ( $args['type'] ?? '' ) ) {
			$url_button = sprintf(
				'<button type="button" class="button url-media" aria-expanded="false" data-insert="%s" data-replace="%s">%s</button>',
				esc_attr__( 'Insert from URL', 'peroks-meta-fields-columns' ),
				esc_attr__( 'Replace from URL', 'peroks-meta-fields-columns' ),
				esc_html( $url ? __( 'Replace from URL', 'peroks-meta-fields-columns' ) : __( 'Insert from URL', 'peroks-meta-fields-columns' ) )
			);
			$url_row    = sprintf( '
				<div class="media-field-control__url" hidden>
					<input type="url" placeholder="%1$s" aria-label="%1$s">
					<button type="button" class="button apply-url">%2$s</button>
					<p class="media-field-control__error" role="alert"></p>
				</div>',
				esc_attr__( 'Paste or type URL', 'peroks-meta-fields-columns' ),
				esc_html__( 'Apply', 'peroks-meta-fields-columns' )
			);
		}

		// The media types the library is filtered by, i.e. `image/*,video/mp4` is `image` and `video/mp4`.
		$types = Convert::to_list( $accept );
		$types = array_map( fn( string $type ): string => str_ends_with( $type, '/*' ) ? substr( $type, 0, -2 ) : $type, $types );
		$label = match ( join( ',', $types ) ) {
			'image' => __( 'Select image', 'peroks-meta-fields-columns' ),
			'video' => __( 'Select video', 'peroks-meta-fields-columns' ),
			default => __( 'Select media', 'peroks-meta-fields-columns' ),
		};

		$attributes = wp_parse_args( $attributes, array_merge( Utils::get_binding_attributes( $key, $args ), [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Convert::to_classes( Utils::get_field_control_class( $args ), 'media' === $field_type ? '' : 'media-field-control' ),
			'data-accept'      => $accept,
			'data-size'        => $size,
			'data-url'         => $url,
			'data-empty'       => $empty,
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] ) );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '
			<div %s>
				<input type="hidden" name="%s" value="%s">
				%s
				<p class="media-field-control__filename" title="%s">%s</p>
				<div class="media-field-control__buttons">
					<button type="button" class="button select-media" data-select="%s" data-replace="%s">%s</button>
					%s
					<button type="button" class="button remove-media"%s>%s</button>
				</div>
				%s
			</div>',
			Convert::to_attributes( $attributes ),
			esc_attr( $key ),
			esc_attr( $media ?: $empty ),
			isset( $args['field']['bindings']['focalpoint'] ) ? '' : '<div class="media-field-control__viewer"></div>',
			esc_attr( $name ),
			esc_html( $name ),
			esc_attr( $label ),
			esc_attr__( 'Replace', 'peroks-meta-fields-columns' ),
			esc_html( $url ? __( 'Replace', 'peroks-meta-fields-columns' ) : $label ),
			$url_button,
			$url ? '' : ' hidden',
			esc_html__( 'Remove', 'peroks-meta-fields-columns' ),
			$url_row,
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}

	/**
	 * Enqueues the assets of a focal point control.
	 *
	 * @param string $key The meta or settings key.
	 * @param array  $args The meta or settings args.
	 */
	public static function focalpoint_enqueue( string $key, array $args ): void {
		$asset_path = Plugin::path( 'build/classic/focalpoint-field-control/index.asset.php' );

		if ( file_exists( $asset_path ) ) {
			$handle     = 'peroks-meta-fields-columns-classic-focalpoint';
			$style_url  = Plugin::url( 'build/classic/focalpoint-field-control/index.css' );
			$script_url = Plugin::url( 'build/classic/focalpoint-field-control/index.js' );
			$asset      = require $asset_path;
			$deps       = array_merge( $asset['dependencies'], [ 'peroks-meta-fields-columns-classic' ] );

			wp_enqueue_style( $handle, $style_url, [], $asset['version'] );
			wp_enqueue_script( $handle, $script_url, $deps, $asset['version'], [ 'strategy' => 'defer' ] );
			wp_set_script_translations( $handle, 'peroks-meta-fields-columns' );
		}
	}

	/**
	 * Renders a focal point control for the media of a bound media field.
	 *
	 * The value is always submitted as an "x,y" string, whatever the meta type, and converted when it is saved. The
	 * script displays the picker once the bound media field has media, and a hint before. Without a bound media
	 * field, only the hint displays, since term, user and setting screens have no featured image.
	 *
	 * @param string $key The meta or settings key.
	 * @param mixed  $value The meta or settings value.
	 * @param array  $args The meta or settings args.
	 *
	 * @return string The rendered control markup.
	 */
	public static function focalpoint_control( string $key, mixed $value, array $args ): string {
		$field_type = Utils::get_field_type( $args );
		$attributes = $args['field']['attributes'] ?? [];
		unset( $attributes['class'] );

		$attributes = wp_parse_args( $attributes, array_merge( Utils::get_binding_attributes( $key, $args ), [
			'id'               => Utils::get_field_control_id( $key ),
			'class'            => Utils::get_field_control_class( $args ),
			'aria-describedby' => Utils::get_field_description_id( $key, $args ),
			'data-context'     => $args['field']['context'] ?? '',
		] ) );

		$attributes = apply_filters( "peroks_meta_fields_columns/{$field_type}/attributes", $attributes, $key, $value, $args );
		$result     = sprintf( '
			<div %s>
				<input type="hidden" name="%s" value="%s">
				<p class="focalpoint-field-control__hint">%s</p>
				<div class="focalpoint-field-control__picker" hidden></div>
			</div>',
			Convert::to_attributes( $attributes ),
			esc_attr( $key ),
			esc_attr( Convert::to_focalpoint( $value ) ),
			esc_html__( 'Select media to set a focal point.', 'peroks-meta-fields-columns' ),
		);

		return apply_filters( "peroks_meta_fields_columns/{$field_type}/render_control", $result, $key, $value, $args );
	}
}
