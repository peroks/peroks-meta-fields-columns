<?php
/**
 * Register test setting fields.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );

use Peroks\Meta_Fields_Columns\Convert;
use Peroks\Meta_Fields_Columns\Setting_Fields;

// Register the demo settings.
add_action( 'init', function () {
	peroks_meta_fields_columns_test_setting_meta();
} );

/**
 * Register test setting fields.
 */
function peroks_meta_fields_columns_test_setting_meta(): void {
	Setting_Fields::register_section( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'test-section-two', [
		'label'       => __( 'Test section two', 'peroks-meta-fields-columns' ),
		'description' => __( 'This is test section two description.', 'peroks-meta-fields-columns' ),
		'priority'    => 95,
	] );

	Setting_Fields::register_section( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'test-section-one', [
		'label'       => __( 'Test section one', 'peroks-meta-fields-columns' ),
		'description' => __( 'This is test section one description.', 'peroks-meta-fields-columns' ),
		'priority'    => 90,
	] );

	Setting_Fields::register_section( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'default', [
		'label'       => __( 'Mandatory default section', 'peroks-meta-fields-columns' ),
		'description' => __( 'For settings, registering the default section is mandatory', 'peroks-meta-fields-columns' ),
		'priority'    => 95,
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_text', [
		'type'              => 'string',
		'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
		'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'text',
			'section' => 'test-section-one',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_email_attributes', [
		'type'              => 'string',
		'label'             => __( 'Email field (attributes)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is an email field description', 'peroks-meta-fields-columns' ),
		'default'           => 'a@example.com',
		'sanitize_callback' => 'sanitize_email',
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'email',
			'attributes' => [
				'autocomplete' => 'username',
				'class'        => 'test-attributes',
				'readonly'     => true,
				'maxlength'    => 20,
				'minlength'    => 2,
				'tabindex'     => 7,
				'spellcheck'   => 'false',
				'inputmode'    => 'text',
				'placeholder'  => 'Placeholder',
				'style'        => 'outline: 2px dashed #c00; --test-gap: 1rem',
				'data-test'    => 'attributes',
				'aria-label'   => 'Text with attributes',
			],
			'section'    => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_tel', [
		'type'              => 'string',
		'label'             => __( 'Tel field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a phone field description', 'peroks-meta-fields-columns' ),
		'default'           => '+47 45 81 02 00',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'tel',
			'section' => 'test-section-one',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_email', [
		'type'              => 'string',
		'label'             => __( 'Email field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is an email field description', 'peroks-meta-fields-columns' ),
		'default'           => 'hello@example.com',
		'sanitize_callback' => 'sanitize_email',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'email',
			'section' => 'test-section-one',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_url', [
		'type'              => 'string',
		'label'             => __( 'URL field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a URL field description', 'peroks-meta-fields-columns' ),
		'default'           => 'https://wordpress.org/',
		'sanitize_callback' => 'esc_url_raw',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'url',
			'section' => 'test-section-one',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_password', [
		'type'              => 'string',
		'label'             => __( 'Password field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a password field description', 'peroks-meta-fields-columns' ),
		'default'           => 'password',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'password',
			'section' => 'test-section-one',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_number', [
		'type'              => 'integer',
		'label'             => __( 'Number field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a number field description', 'peroks-meta-fields-columns' ),
		'default'           => 10,
		'sanitize_callback' => fn( $value ) => intval( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type'     => 'number',
			'section'  => 'test-section-two',
			'priority' => 8,
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_color', [
		'type'              => 'string',
		'label'             => __( 'Color field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a color field description', 'peroks-meta-fields-columns' ),
		'default'           => '#ff0000',
		'sanitize_callback' => [ Convert::class, 'to_color' ],
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'color',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_color_no_alpha', [
		'type'              => 'string',
		'label'             => __( 'Color field (no opacity)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a color field description', 'peroks-meta-fields-columns' ),
		'default'           => '#ff0000',
		'sanitize_callback' => [ Convert::class, 'to_color' ],
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'color',
			'attributes' => [ 'enableAlpha' => false ],
			'section'    => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_color_hex', [
		'type'              => 'string',
		'label'             => __( 'Color field (sanitize_hex_color)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a color field description', 'peroks-meta-fields-columns' ),
		'default'           => '#ff0000',
		'sanitize_callback' => 'sanitize_hex_color',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'color',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_color_palette', [
		'type'              => 'string',
		'label'             => __( 'Color palette field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a color palette field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => fn( $value ) => sanitize_html_class( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'color-palette',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_color_palette_filtered', [
		'type'              => 'string',
		'label'             => __( 'Color palette field (filtered)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a color palette field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => fn( $value ) => sanitize_html_class( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'color-palette',
			'section' => 'test-section-two',
			'options' => [ 'accent-3', 'contrast', 'base' ],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_gradient_palette', [
		'type'              => 'string',
		'label'             => __( 'Gradient palette field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a gradient palette field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => fn( $value ) => sanitize_html_class( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'gradient-palette',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_gradient_palette_filtered', [
		'type'              => 'string',
		'label'             => __( 'Gradient palette field (filtered)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a gradient palette field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => fn( $value ) => sanitize_html_class( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'gradient-palette',
			'section' => 'test-section-two',
			'options' => [ 'gradient-5', 'gradient-2' ],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_datetime', [
		'type'              => 'string',
		'label'             => __( 'DateTime field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a DateTime field description', 'peroks-meta-fields-columns' ),
		'default'           => '2026-09-13T12:00:00',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'datetime',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_date', [
		'type'              => 'string',
		'label'             => __( 'Date field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a date field description', 'peroks-meta-fields-columns' ),
		'default'           => '2026-09-13',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'date',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_time', [
		'type'              => 'string',
		'label'             => __( 'Time field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a time field description', 'peroks-meta-fields-columns' ),
		'default'           => '12:00',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'time',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_checkbox', [
		'type'              => 'boolean',
		'label'             => __( 'Checkbox field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a checkbox field description', 'peroks-meta-fields-columns' ),
		'default'           => false,
		'sanitize_callback' => 'rest_sanitize_boolean',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'checkbox',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_checkbox_integer', [
		'type'              => 'integer',
		'label'             => __( 'Checkbox field (integer)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a checkbox field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'checkbox',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_checkbox_string', [
		'type'              => 'string',
		'label'             => __( 'Checkbox field (string)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a checkbox field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'checkbox',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_toggle', [
		'type'              => 'boolean',
		'label'             => __( 'Toggle field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a toggle field description', 'peroks-meta-fields-columns' ),
		'default'           => false,
		'sanitize_callback' => 'rest_sanitize_boolean',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'toggle',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_toggle_integer', [
		'type'              => 'integer',
		'label'             => __( 'Toggle field (integer)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a toggle field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'toggle',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_toggle_string', [
		'type'              => 'string',
		'label'             => __( 'Toggle field (string)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a toggle field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'toggle',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_multibox', [
		'type'              => 'array',
		'label'             => __( 'Multibox field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a multibox field description', 'peroks-meta-fields-columns' ),
		'default'           => [ 'option1', 'option3' ],
		'sanitize_callback' => fn( $value ) => Convert::to_array( $value ),
		'show_in_rest'      => [
			'schema' => [
				'type'  => 'array',
				'items' => [
					'type' => 'string',
				],
			],
		],
		'field'             => [
			'type'    => 'multibox',
			'section' => 'test-section-two',
			'options' => [
				'option1' => __( 'Option 1', 'peroks-meta-fields-columns' ),
				'option2' => __( 'Option 2', 'peroks-meta-fields-columns' ),
				'option3' => __( 'Option 3', 'peroks-meta-fields-columns' ),
			],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_radio', [
		'type'              => 'string',
		'label'             => __( 'Radio field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a radio field description', 'peroks-meta-fields-columns' ),
		'default'           => 'option2',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'radio',
			'section' => 'test-section-two',
			'options' => [
				'option1' => __( 'Option 1', 'peroks-meta-fields-columns' ),
				'option2' => __( 'Option 2', 'peroks-meta-fields-columns' ),
				'option3' => __( 'Option 3', 'peroks-meta-fields-columns' ),
			],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_dropdown', [
		'type'              => 'string',
		'label'             => __( 'Dropdown field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a dropdown field description', 'peroks-meta-fields-columns' ),
		'default'           => 'option2',
		'sanitize_callback' => 'sanitize_text_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'dropdown',
			'section' => 'test-section-two',
			'options' => [
				'option1' => __( 'Option 1', 'peroks-meta-fields-columns' ),
				'option2' => __( 'Option 2', 'peroks-meta-fields-columns' ),
				'option3' => __( 'Option 3', 'peroks-meta-fields-columns' ),
			],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_post_selector', [
		'type'              => 'integer',
		'label'             => __( 'Post Selector field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a post selector field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'post-selector',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_post_selector_filtered', [
		'type'              => 'integer',
		'label'             => __( 'Post Selector field (filtered pages)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a post selector field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'post-selector',
			'attributes' => [
				'post_type'   => 'page',
				'post_status' => 'publish,private',
				'sort_column' => 'post_date',
				'sort_order'  => 'DESC',
			],
			'section'    => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_post_picker', [
		'type'              => 'integer',
		'label'             => __( 'Post Picker field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a post picker field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'    => 'post-picker',
			'section' => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_post_picker_page', [
		'type'              => 'integer',
		'label'             => __( 'Post Picker field (pages)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a post picker field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'post-picker',
			'attributes' => [ 'post_type' => 'page' ],
			'section'    => 'test-section-two',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_textarea', [
		'type'              => 'string',
		'label'             => __( 'Textarea field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a textarea field description', 'peroks-meta-fields-columns' ),
		'default'           => __( 'Default textarea content', 'peroks-meta-fields-columns' ),
		'sanitize_callback' => 'sanitize_textarea_field',
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'textarea',
			'attributes' => [ 'rows' => 3 ],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_richtext', [
		'type'              => 'string',
		'label'             => __( 'Richtext field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a richtext field description', 'peroks-meta-fields-columns' ),
		/* translators: %s: the word "richtext", rendered bold to demonstrate stored HTML formatting. */
		'default'           => sprintf( __( 'Default %s content', 'peroks-meta-fields-columns' ), '<strong>' . __( 'richtext', 'peroks-meta-fields-columns' ) . '</strong>' ),
		'sanitize_callback' => fn( $value ) => current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value ),
		'show_in_rest'      => true,
		'field'             => [
			'type' => 'richtext',
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_list', [
		'type'              => 'array',
		'label'             => __( 'List field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a list field description', 'peroks-meta-fields-columns' ),
		'default'           => [
			__( 'List item 1', 'peroks-meta-fields-columns' ),
			__( 'List item 2', 'peroks-meta-fields-columns' ),
			__( 'List item 3', 'peroks-meta-fields-columns' ),
		],
		'sanitize_callback' => fn( $value ) => Convert::to_list( $value, "\n" ),
		'show_in_rest'      => [
			'schema' => [
				'type'  => 'array',
				'items' => [
					'type' => 'string',
				],
			],
		],
		'field'             => [
			'type'       => 'list',
			'attributes' => [ 'rows' => 3 ],
		],
	] );

	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_media_image', [
		'type'              => 'integer',
		'label'             => __( 'Media field (image)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a media field description', 'peroks-meta-fields-columns' ),
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'media',
			'attributes' => [ 'accept' => 'image/*' ],
		],
	] );

	// Bound to the media field above, which then hides its preview, stored as an object.
	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_media_image_focal', [
		'type'              => 'object',
		'label'             => __( 'Media focal point (image)', 'peroks-meta-fields-columns' ),
		'default'           => [
			'x' => 0.5,
			'y' => 0.5,
		],
		'sanitize_callback' => fn( $value ) => Convert::to_focalpoint( $value, 'object' ),
		'show_in_rest'      => [
			'schema' => [
				'type'       => 'object',
				'properties' => [
					'x' => [ 'type' => 'number' ],
					'y' => [ 'type' => 'number' ],
				],
			],
		],
		'field'             => [
			'type' => 'focalpoint',
			'bind' => 'peroks_meta_fields_columns_test_media_image',
		],
	] );

	// Without an accept attribute, images and videos are accepted. A string meta type also takes an external URL.
	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_media', [
		'type'              => 'string',
		'label'             => __( 'Media field', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a media field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => [ Convert::class, 'to_media' ],
		'show_in_rest'      => true,
		'field'             => [
			'type' => 'media',
		],
	] );

	// Only these MIME types. The binding can also be declared on the media field.
	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_media_files', [
		'type'              => 'string',
		'label'             => __( 'Media field (MP4, PDF)', 'peroks-meta-fields-columns' ),
		'description'       => __( 'This is a media field description', 'peroks-meta-fields-columns' ),
		'default'           => '',
		'sanitize_callback' => [ Convert::class, 'to_media' ],
		'show_in_rest'      => true,
		'field'             => [
			'type'       => 'media',
			'bind'       => 'peroks_meta_fields_columns_test_media_files_focal',
			'attributes' => [ 'accept' => 'video/mp4,application/pdf' ],
		],
	] );

	// Stored as a CSS position. A PDF has no focal point, only a hint.
	register_setting( PEROKS_META_FIELDS_COLUMNS_DEMO_PAGE, 'peroks_meta_fields_columns_test_media_files_focal', [
		'type'              => 'string',
		'label'             => __( 'Media focal point (MP4, PDF)', 'peroks-meta-fields-columns' ),
		'default'           => '50% 50%',
		'sanitize_callback' => fn( $value ) => Convert::to_focalpoint( $value, 'css' ),
		'show_in_rest'      => true,
		'field'             => [
			'type' => 'focalpoint',
		],
	] );
}
