/**
 * External dependencies
 */
import type { ComponentProps, ComponentType, ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import type { BaseControl } from '@wordpress/components';

export type BasicType = string | number | boolean;
// Null deletes the meta value through the REST API, so the registered default applies.
export type MetaValueType = BasicType | BasicType[] | Record<string, BasicType> | null;

/**
 * The REST schema of a meta value, the parts the conversion reads. See the PHP Convert::to_schema().
 */
export type SchemaProps = {
	type?: string | string[];
	enum?: unknown[];
	format?: string;
	pattern?: string;
	items?: SchemaProps;
	properties?: Record<string, SchemaProps>;
	// Whether an empty string is valid, decided by core in PHP. Only in the editor's copy of the schema.
	acceptsEmpty?: boolean;
};

export type OptionProps = {
	value: string;
	label: string;
};

export type BindingProps = {
	/** The meta key of the bound field. */
	key: string;

	/** The registered meta type of the bound meta key, i.e. `string` or `object`. */
	type: string;

	/** The label of the bound meta key. */
	label?: string;

	/** The description of the bound meta key. */
	description?: string;
};

/** The `field` args of a meta key. */
export type FieldArgs = {
	type: string;
	section?: string;
	// The fields this field is bound to, keyed by field type. Resolved server-side for both fields of a
	// binding, whichever declared it — see Post_Fields::resolve_bindings().
	bindings?: Record<string, BindingProps>;
	// The `attributes` as React props, see the PHP Convert::to_props(): `style` is an object.
	attributes?: Record<string, BasicType | Record<string, BasicType>>;
	// Pre-resolved server-side into an explicit value/label list — see
	// Post_Fields::init_fields() and Utils::get_option_keys().
	options?: OptionProps[];
	// Resolved server-side, with the peroks_meta_fields_columns/separator filter — see Utils::get_field_separator().
	separator: string;
	priority?: number;
	// Any other args of the field type, i.e. `api_key` or `post_type`, also those of custom field types.
	[key: string]: unknown;
};

/** The args of a registered meta key with a field, as sent to the block editor. */
export type MetaArgs = {
	type: string;
	label: string;
	description?: string;
	single: boolean;
	field: FieldArgs;
	// The REST schema of the value, see Schema::for_field().
	schema?: SchemaProps;
};

export type PostSectionProps = {
	label: string;
	description: string;
	priority?: number;
	open?: boolean;
	fields: Record<string, MetaArgs>;
};

/**
 * The props of a field type's component, also the context of the `peroksMetaFieldsColumns.editor.RenderField` filter.
 */
export type FieldProps = {
	fieldType: string;
	value: MetaValueType;
	metaArgs: MetaArgs;
	metaKey: string;
	baseProps: Omit<ComponentProps<typeof BaseControl>, 'children'>;
	postMeta: Record<string, MetaValueType>;
	setPostMeta: (meta: Record<string, MetaValueType>) => void;
};

/** The props of a field made of several controls, see BaseFieldset. */
export type BaseFieldsetProps = {
	baseProps: FieldProps['baseProps'];
	children: ReactNode;
};

/** The settings of a field type, see registerFieldType(). */
export type FieldTypeSettings = {
	/** Renders a field of this type: label, control and description. */
	field: ComponentType<FieldProps>;
};

export type RenderFieldsProps = {
	fields: Record<string, MetaArgs>;
	postMeta: Record<string, MetaValueType>;
	setPostMeta: (meta: Record<string, MetaValueType>) => void;
};

declare global {
	interface Window {
		peroksMetaFieldsColumnsPostSections: Record<string, PostSectionProps>;
	}
}
