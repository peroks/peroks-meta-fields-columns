/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type {
	AttributeValue,
	ColumnDefinition,
	Definition,
	DefinitionInput,
	FieldDefinition,
	FieldType,
	MetaType,
	ObjectType,
	Option,
} from './types';

/** The state of the definition form: a flat shape that the inputs can bind to. */
export type Draft = {
	id: string;
	object: ObjectType;
	subtypes: string[];
	isNew: boolean;
	key: string;
	labelTouched: boolean;
	label: string;
	description: string;
	metaType: MetaType;
	defaultValue: string;
	showInRest: boolean;
	hasField: boolean;
	fieldType: string;
	priority: string;
	attributes: Record<string, AttributeValue>;
	options: Option[];
	hasColumn: boolean;
	columnName: string;
	columnPosition: string;
	hidden: boolean;
	sortable: boolean;
	searchable: boolean;
};

/** The draft of a new definition. */
export function emptyDraft(): Draft {
	return {
		id: '',
		object: 'post',
		subtypes: [],
		isNew: true,
		key: '',
		labelTouched: false,
		label: '',
		description: '',
		metaType: 'string',
		defaultValue: '',
		showInRest: true,
		hasField: true,
		fieldType: 'text',
		priority: '10',
		attributes: {},
		options: [],
		hasColumn: false,
		columnName: '',
		columnPosition: '',
		hidden: false,
		sortable: false,
		searchable: false,
	};
}

/** The field part of a draft, from the field of a definition or of a registration. */
export function fieldDraft(field: FieldDefinition | null): Partial<Draft> {
	const attributes = field && !Array.isArray(field.attributes) ? field.attributes : {};

	return {
		hasField: Boolean(field),
		fieldType: field?.type ?? 'text',
		priority: String(field?.priority ?? 10),
		attributes,
		options: field?.options ?? [],
	};
}

/** The column part of a draft, from the column of a definition or of a registration. */
export function columnDraft(column: ColumnDefinition | null): Partial<Draft> {
	return {
		hasColumn: Boolean(column),
		columnName: column?.name ?? '',
		columnPosition: null === column?.position || undefined === column?.position ? '' : String(column.position),
		hidden: column?.hidden ?? false,
		sortable: column?.sortable ?? false,
		searchable: column?.searchable ?? false,
	};
}

/** The draft of a stored definition. */
export function toDraft(definition: Definition): Draft {
	const { field, column, meta } = definition;

	return {
		...emptyDraft(),
		...fieldDraft(field),
		...columnDraft(column),
		id: definition.id,
		object: definition.object,
		subtypes: definition.subtypes,
		isNew: !!meta,
		key: definition.key,
		labelTouched: true,
		label: definition.label,
		description: definition.description,
		metaType: meta?.type ?? 'string',
		defaultValue: null === meta?.default || undefined === meta?.default ? '' : String(meta.default),
		showInRest: meta?.show_in_rest ?? 'post' === definition.object,
	};
}

/** A new, unsaved draft that starts as a copy of a definition. Its key can be changed until it is created. */
export function toCopy(definition: Definition): Draft {
	return {
		...toDraft(definition),
		id: '',
		key: `${definition.key}_copy`,
		label: sprintf(
			/* translators: %s: the label of the definition that is copied. */
			__('%s (copy)', 'peroks-meta-fields-columns'),
			definition.label
		),
	};
}

/** Turns a draft into what the abilities take: empty values are left out, the server validates the rest. */
export function toDefinition(draft: Draft, fieldTypes: FieldType[]): DefinitionInput {
	const fieldType = fieldTypes.find((type) => type.name === draft.fieldType);
	const allowed = Object.keys(fieldType?.attributes ?? {});
	const attributes = Object.fromEntries(
		Object.entries(draft.attributes).filter(([name, value]) => allowed.includes(name) && '' !== value)
	);
	const position = draft.columnPosition.trim();
	const typedPriority = Number.parseInt(draft.priority, 10);
	const priority = Number.isNaN(typedPriority) ? 10 : typedPriority;

	let defaultValue: string | boolean | null = draft.defaultValue;

	if ('boolean' === draft.metaType) {
		defaultValue = '' === draft.defaultValue ? null : 'true' === draft.defaultValue;
	}

	return {
		...(draft.id ? { id: draft.id } : {}),
		object: draft.object,
		subtypes: 'user' === draft.object ? [] : draft.subtypes,
		key: draft.key.trim(),
		label: draft.label.trim(),
		description: draft.description.trim(),
		meta: draft.isNew ? { type: draft.metaType, default: defaultValue, show_in_rest: draft.showInRest } : null,
		field: draft.hasField
			? {
					type: draft.fieldType,
					priority,
					attributes,
					options: fieldType?.options ? draft.options : [],
				}
			: null,
		column: draft.hasColumn
			? {
					name: draft.columnName.trim(),
					position: position || null,
					hidden: draft.hidden,
					sortable: draft.sortable,
					searchable: draft.searchable,
				}
			: null,
	};
}

/** Turns a meta key into a label to start from: `event_date` becomes `Event date`. */
export function humanize(key: string): string {
	const words = key.replaceAll('_', ' ').replaceAll('-', ' ').split(' ').filter(Boolean).join(' ');
	return words.charAt(0).toUpperCase() + words.slice(1);
}
