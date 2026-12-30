<?php
/**
 * The field types that can be defined on the meta definition screen.
 *
 * @package peroks-meta-fields-columns
 */

declare( strict_types = 1 );
namespace Peroks\Meta_Fields_Columns;

defined( 'ABSPATH' ) || exit;

/**
 * The field types that can be defined on the meta definition screen.
 */
class Field_Types {

	/**
	 * Gets the field types with what each of them accepts.
	 *
	 * Each type has a label, the meta types it can store (the first is the default), the object types it works for,
	 * whether it needs a list of options and the HTML attributes it accepts, with their type.
	 *
	 * @return array The field types, keyed by the field type name.
	 */
	public static function get_all(): array {
		$placeholder = [ 'placeholder' => 'string' ];

		return [
			'text'             => [
				'label'      => __( 'Text', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => $placeholder,
			],
			'textarea'         => [
				'label'      => __( 'Textarea', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => $placeholder + [ 'rows' => 'number' ],
			],
			'email'            => [
				'label'      => __( 'Email', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => $placeholder,
			],
			'url'              => [
				'label'      => __( 'URL', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => $placeholder,
			],
			'tel'              => [
				'label'      => __( 'Phone', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => $placeholder,
			],
			'password'         => [
				'label' => __( 'Password', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'number'           => [
				'label'      => __( 'Number', 'peroks-meta-fields-columns' ),
				'types'      => [ 'integer', 'number' ],
				'attributes' => $placeholder + [
					'min'  => 'number',
					'max'  => 'number',
					'step' => 'number',
				],
			],
			'color'            => [
				'label'      => __( 'Color picker', 'peroks-meta-fields-columns' ),
				'types'      => [ 'string' ],
				'attributes' => [ 'enableAlpha' => 'boolean' ],
			],
			'color-palette'    => [
				'label' => __( 'Color palette', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'gradient-palette' => [
				'label' => __( 'Gradient palette', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'date'             => [
				'label' => __( 'Date', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'datetime'         => [
				'label' => __( 'Date and time', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'time'             => [
				'label' => __( 'Time', 'peroks-meta-fields-columns' ),
				'types' => [ 'string' ],
			],
			'checkbox'         => [
				'label' => __( 'Checkbox', 'peroks-meta-fields-columns' ),
				'types' => [ 'boolean', 'integer', 'string' ],
			],
			'toggle'           => [
				'label' => __( 'Toggle', 'peroks-meta-fields-columns' ),
				'types' => [ 'boolean', 'integer', 'string' ],
			],
			'multibox'         => [
				'label'   => __( 'Multibox', 'peroks-meta-fields-columns' ),
				'types'   => [ 'array' ],
				'options' => true,
			],
			'radio'            => [
				'label'   => __( 'Radio buttons', 'peroks-meta-fields-columns' ),
				'types'   => [ 'string', 'integer' ],
				'options' => true,
			],
			'dropdown'         => [
				'label'   => __( 'Dropdown', 'peroks-meta-fields-columns' ),
				'types'   => [ 'string', 'integer' ],
				'options' => true,
			],
			'list'             => [
				'label' => __( 'List', 'peroks-meta-fields-columns' ),
				'types' => [ 'array' ],
			],
			'post-selector'    => [
				'label'      => __( 'Post selector', 'peroks-meta-fields-columns' ),
				'types'      => [ 'integer' ],
				'attributes' => [ 'post_type' => 'string' ],
			],
			'post-picker'      => [
				'label'      => __( 'Post picker', 'peroks-meta-fields-columns' ),
				'types'      => [ 'integer' ],
				'attributes' => $placeholder + [ 'post_type' => 'string' ],
			],
			'media'            => [
				'label'      => __( 'Media', 'peroks-meta-fields-columns' ),
				'types'      => [ 'integer', 'string' ],
				'attributes' => [ 'accept' => 'string' ],
			],
			'richtext'         => [
				'label'   => __( 'Rich text', 'peroks-meta-fields-columns' ),
				'types'   => [ 'string' ],
				'objects' => [ 'term', 'user' ],
			],
		];
	}

	/**
	 * Gets one field type.
	 *
	 * @param string $name The field type name.
	 *
	 * @return array|null The field type or null if it doesn't exist.
	 */
	public static function get( string $name ): array|null {
		return static::get_all()[ $name ] ?? null;
	}

	/**
	 * Checks if a field type works for an object type.
	 *
	 * @param array  $field_type  The field type.
	 * @param string $object_type The object type: post, term or user.
	 *
	 * @return bool True if the field type works for the object type.
	 */
	public static function supports_object( array $field_type, string $object_type ): bool {
		return in_array( $object_type, $field_type['objects'] ?? [ 'post', 'term', 'user' ], true );
	}

	/**
	 * Gets the `field` meta arg of a definition.
	 *
	 * @param array $definition The definition.
	 *
	 * @return array The `field` arg for a meta registration.
	 */
	public static function get_field_args( array $definition ): array {
		$field = $definition['field'];
		$args  = [
			'type'     => $field['type'],
			'priority' => $field['priority'] ?? 10,
		];

		if ( $field['attributes'] ) {
			$args['attributes'] = $field['attributes'];
		}

		if ( $field['options'] ) {
			$args['options'] = array_column( $field['options'], 'label', 'value' );
			$args['store']   = 'key';
		}

		return $args;
	}

	/**
	 * Gets the REST schema of the value of new meta, i.e. the items of an array or the format of a string.
	 *
	 * Without a field, array meta is shown as a list and a string is a line of text.
	 *
	 * @param array      $meta  The meta type and default.
	 * @param array|null $field The field of the definition.
	 *
	 * @return array The REST schema.
	 */
	public static function get_schema( array $meta, array|null $field ): array {
		$column_type = 'array' === $meta['type'] ? 'list' : 'text';
		$field_args  = $field ? static::get_field_args( [ 'field' => $field ] ) : [ 'type' => $column_type ];

		return Schema::for_field( [
			'type'  => $meta['type'],
			'field' => $field_args,
		] );
	}
}
