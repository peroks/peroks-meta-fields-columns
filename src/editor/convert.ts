/**
 * WordPress dependencies
 */
import { date, getDate } from '@wordpress/date';

/**
 * Internal dependencies
 */
import type { BasicType, MetaValueType, SchemaProps } from './types';
import { parseFocalpoint } from '../shared/focalpoint-value';

/**
 * Convert utility class for data type conversions.
 */
export class Convert {
	/**
	 * Converts a value to a boolean, like core's rest_sanitize_boolean(): the strings 'false' and '0' are false, and
	 * so is an empty string, where a plain Boolean() would make them true.
	 *
	 * @param value The value to convert, i.e. a stored checkbox value: true, 1, '1', '' or 'false'.
	 *
	 * @return The boolean.
	 */
	static toBoolean(value: unknown): boolean {
		return typeof value === 'string' ? !['', '0', 'false'].includes(value.toLowerCase()) : Boolean(value);
	}

	/**
	 * Converts a value to a string representation.
	 *
	 * @param value     The value to convert.
	 * @param separator The separator to use for arrays or objects.
	 *
	 * @return The string representation of the value.
	 */
	static toString(value: unknown, separator: string = ','): string {
		if (value === null || value === undefined) {
			return '';
		}
		if (typeof value === 'boolean') {
			return value ? '1' : '';
		}
		if (Array.isArray(value)) {
			return value.map((item) => Convert.toString(item, separator)).join(separator);
		}
		if (typeof value === 'object') {
			return Convert.toString(Object.values(value as Record<string, unknown>), separator);
		}
		return String(value);
	}

	/**
	 * Converts a value to an array, like the PHP Convert::to_array().
	 *
	 * A string is split on the separator, then trimmed, filtered for empty entries, and deduplicated. An array is
	 * returned as it is, an object as its values, any other value as a one item array, and null as an empty array.
	 *
	 * @param value     The value to convert.
	 * @param separator The separator to use for strings.
	 *
	 * @return The array representation of the value.
	 */
	static toArray(value: unknown, separator: string = ','): (string | number)[] {
		if (typeof value === 'string') {
			return [...new Set(Convert.toList(value, separator))] as string[];
		}
		if (Array.isArray(value)) {
			return value;
		}
		if (Convert.isRecord(value)) {
			return Object.values(value) as (string | number)[];
		}
		return value === null || value === undefined ? [] : [value as string | number];
	}

	/**
	 * Converts a value to the shape of a REST schema, like the PHP Convert::to_schema().
	 *
	 * Only the shape changes: an empty value the schema doesn't accept becomes null (deleted, so the default
	 * applies), a list string becomes an array and a list a string, a "lat,lng" string an object, and a date or
	 * datetime the stored format of a date or date-time schema, see toStoredDatetime(). Invalid content is kept, and so
	 * is an array or object that would lose its keys or nested parts as a string, so the REST API rejects it.
	 *
	 * @param value     The value a control produced.
	 * @param schema    The REST schema of the value.
	 * @param separator The separator between array items in a string.
	 *
	 * @return The converted value, or null for an empty value.
	 */
	static toSchema(value: unknown, schema: SchemaProps, separator: string = ','): MetaValueType {
		const type = Convert.getSchemaType(value, schema);

		// A string schema gets a list or boolean joined first, which can leave it empty.
		if (type === 'string' && (typeof value === 'boolean' || Convert.isFlatList(value))) {
			value = Convert.toString(value, separator);
		}

		if (value === '') {
			// PHP asks core's rest_validate_value_from_schema() and sends the answer with the schema (acceptsEmpty), so
			// the editor decides like the REST API, whatever the schema's rules. A schema without it accepts an empty string.
			const accepted = type === 'string' && schema.acceptsEmpty !== false;
			return accepted ? '' : null;
		}

		switch (type) {
			case 'string':
				return Convert.toSchemaString(value, schema);
			case 'integer':
			case 'number':
				return typeof value === 'boolean' ? Number(value) : (value as MetaValueType);
			case 'array':
				return Convert.toSchemaArray(value, schema, separator);
			case 'object':
				return Convert.toSchemaObject(value, schema);
			default:
				return value as MetaValueType;
		}
	}

	/**
	 * Gets the type to convert a value to. Of several types, like ['string', 'array'], it's the first that fits the value,
	 * like core's rest_get_best_type_for_value() in PHP. Otherwise the first is used.
	 *
	 * @param value  The value.
	 * @param schema The REST schema of the value.
	 *
	 * @return The type, never null.
	 */
	protected static getSchemaType(value: unknown, schema: SchemaProps): string {
		const types: string[] = [schema.type ?? 'string'].flat().filter((name) => name !== 'null');

		// An empty string also passes for an array and an object, but core reads it as a string.
		if (value === '' && types.includes('string')) {
			return 'string';
		}

		// Core's checks. It reads any scalar as an array, i.e. a comma separated string, and a list also as an object.
		const isScalar = ['string', 'number', 'boolean'].includes(typeof value);
		const isNumeric =
			typeof value !== 'boolean' && isScalar && String(value).trim() !== '' && !Number.isNaN(Number(value));
		const fits: Record<string, boolean> = {
			array: isScalar || Array.isArray(value),
			object: value === '' || Array.isArray(value) || Convert.isRecord(value),
			integer: isNumeric && Number.isInteger(Number(value)),
			number: isNumeric,
			boolean: isScalar && ['true', 'false', '0', '1'].includes(String(value).toLowerCase()),
			string: typeof value === 'string',
		};

		return types.find((name) => fits[name]) ?? types[0] ?? 'string';
	}

	/**
	 * Checks if a value is a list without nested arrays or objects, which can be joined to a string without losing parts.
	 *
	 * @param value The value to check.
	 *
	 * @return True for a flat list.
	 */
	protected static isFlatList(value: unknown): value is unknown[] {
		return Array.isArray(value) && !value.some((item) => Array.isArray(item) || Convert.isRecord(item));
	}

	/**
	 * Converts a value to the shape of a string schema, see toSchema().
	 *
	 * @param value  The value, not empty.
	 * @param schema The string schema.
	 *
	 * @return A date or date-time in its stored format, any other string as it is.
	 */
	protected static toSchemaString(value: unknown, schema: SchemaProps): MetaValueType {
		if (schema.format === 'date') {
			return Convert.toStoredDatetime(value, 'Y-m-d');
		}
		if (schema.format === 'date-time') {
			return Convert.toStoredDatetime(value, 'Y-m-d\\TH:i:s');
		}
		return value as MetaValueType;
	}

	/**
	 * Converts a value to the shape of an array schema, see toSchema().
	 *
	 * @param value     The value, not empty.
	 * @param schema    The array schema.
	 * @param separator The separator between the items in a string.
	 *
	 * @return A string split on the separator, trimmed and without empty items, each item converted to the items schema.
	 */
	protected static toSchemaArray(value: unknown, schema: SchemaProps, separator: string): MetaValueType {
		const list = typeof value === 'string' ? Convert.toList(value, separator) : value;
		const items = schema.items;

		if (Array.isArray(list) && items) {
			return list.map((item) => Convert.toSchema(item, items, separator)) as BasicType[];
		}
		return list as MetaValueType;
	}

	/**
	 * Converts a value to the shape of an object schema, see toSchema().
	 *
	 * @param value  The value, not empty.
	 * @param schema The object schema.
	 *
	 * @return A "lat,lng" string or a list paired with the schema's properties in their order, each property
	 *         converted to its schema. Without properties in the schema, the value as it is.
	 */
	protected static toSchemaObject(value: unknown, schema: SchemaProps): MetaValueType {
		const properties = schema.properties ?? {};
		const names = Object.keys(properties);

		if (!names.length) {
			return value as MetaValueType;
		}

		// Empty parts are kept, like in PHP, so a "lat,,alt" doesn't move the altitude to the longitude.
		const parts = typeof value === 'string' ? value.split(',').map((part) => part.trim()) : value;
		const object = Array.isArray(parts) ? Convert.toRecord(parts, names) : parts;

		if (Convert.isRecord(object)) {
			const entries = Object.entries(object).map(([name, item]) => [
				name,
				properties[name] ? Convert.toSchema(item, properties[name]) : item,
			]);
			return Object.fromEntries(entries);
		}
		return object as MetaValueType;
	}

	/**
	 * Converts a string or array to a list, trimmed and without empty items, like the PHP Convert::to_list().
	 *
	 * A string is split on the separator. Empty items are dropped, so it isn't for a list being typed.
	 *
	 * @param value     The string to split, or an array.
	 * @param separator The separator between the items in a string.
	 *
	 * @return The items.
	 */
	static toList(value: string | unknown[], separator: string = ','): unknown[] {
		const list = typeof value === 'string' ? value.split(separator) : value;
		return list
			.map((item) => (typeof item === 'string' ? item.trim() : item))
			.filter((item) => item !== '' && item !== null && item !== undefined);
	}

	/**
	 * Checks if a value is a plain object (a record), not an array or null.
	 *
	 * @param value The value to check.
	 *
	 * @return True for a plain object.
	 */
	protected static isRecord(value: unknown): value is Record<string, unknown> {
		return typeof value === 'object' && value !== null && !Array.isArray(value);
	}

	/**
	 * Pairs a list with names in their order, i.e. [ 59.9, 10.7 ] with lat and lng.
	 *
	 * @param values The values.
	 * @param names  The names.
	 *
	 * @return The named values, as many as there are both.
	 */
	protected static toRecord(values: unknown[], names: string[]): Record<string, unknown> {
		const count = Math.min(values.length, names.length);
		return Object.fromEntries(names.slice(0, count).map((name, index) => [name, values[index]]));
	}

	/**
	 * Converts a date or datetime to a stored format, for writing, like the PHP Convert::to_stored_datetime().
	 *
	 * Like core, a value is a local time in the site's timezone: a value with a timezone is converted to it, and a time
	 * it skips (daylight saving) moves forward. A value that can't be parsed is returned unchanged, so validation
	 * decides.
	 *
	 * @param value  The date or datetime, not empty.
	 * @param format The stored format, a PHP date() format string.
	 *
	 * @return The stored date or datetime, or the value unchanged.
	 */
	protected static toStoredDatetime(value: unknown, format: string): MetaValueType {
		const parsed = typeof value === 'string' ? getDate(value) : null;

		// A date that exists, unlike 2026-02-30 or a value that isn't a date at all.
		if (parsed && !Number.isNaN(parsed.getTime())) {
			return date(format, parsed);
		}
		return value as MetaValueType;
	}

	/**
	 * Converts a focal point in any format to the meta type, like the PHP Convert::to_focalpoint().
	 *
	 * The REST API validates a meta value against its type before the sanitize callback runs, so object and array meta
	 * get an object and array, and any other meta type an "x,y" string. The sanitize callback decides the stored format.
	 *
	 * @param value The focal point: an object with x and y, an [ x, y ] array, or an "x,y" string.
	 * @param type  The meta type: 'object', 'array', or any other type for an "x,y" string.
	 *
	 * @return The focal point in the meta type's format, an empty value when it can't be parsed.
	 */
	static toFocalpoint(value: unknown, type: string | undefined): MetaValueType {
		const point = parseFocalpoint(value);

		if (type === 'object') {
			return point ?? {};
		}
		if (type === 'array') {
			return point ? [point.x, point.y] : [];
		}
		return point ? `${point.x},${point.y}` : '';
	}

	/**
	 * Converts a time to a time input's and the stored time format (HH:mm), like the PHP Convert::to_time(), but without
	 * converting a timezone offset.
	 *
	 * @param value The time, i.e. HH:mm:ss or a datetime.
	 *
	 * @return The time, or the value unchanged when it isn't a time.
	 */
	static toTime(value: unknown): unknown {
		const [, hours, minutes] = Convert.toString(value).match(/(\d{2}):(\d{2})/) ?? [];
		return hours ? `${hours}:${minutes}` : value;
	}

	/**
	 * Converts a string to kebab case, like the PHP Convert::to_kebab().
	 *
	 * @param value The string, i.e. a snake_case or camelCase key.
	 *
	 * @return The kebab-case string.
	 */
	static toKebab(value: string): string {
		return value
			.replace(/_/g, '-') // Replace underscores with hyphens
			.replace(/([a-z])([A-Z])/g, '$1-$2') // Hyphenate a capital after a lowercase letter, like the PHP Convert::to_kebab()
			.toLowerCase(); // Convert to lowercase
	}
}
