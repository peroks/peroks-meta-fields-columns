/**
 * External dependencies
 */
import type { ComponentProps } from 'react';

/**
 * WordPress dependencies
 */
import type { Element } from '@wordpress/element';
import { DatePicker } from '@wordpress/components';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import { BaseFieldset } from '../base-fieldset';
import { Convert } from '../convert';

export default function Field(props: FieldProps): Element {
	const { baseProps, metaArgs, metaKey, postMeta, setPostMeta } = props;
	const options = (metaArgs.field.attributes ?? {}) as ComponentProps<typeof DatePicker>;
	const { startOfWeek = 1 } = options;
	const stored = Convert.toString(postMeta[metaKey], metaArgs.field.separator);

	// The picker crashes the editor on a string that Date can't read, so only a readable one is passed on.
	const currentDate = Number.isFinite(Date.parse(stored)) ? stored : undefined;

	// The picker keeps the time of the current value (YYYY-MM-DDTHH:mm:ss). Like <input type="date">, the field emits
	// only the date, and the schema conversion adds the time for the stored format.
	const onDateChange = (date: string) => setPostMeta({ [metaKey]: date.slice(0, 10) });

	return (
		<BaseFieldset baseProps={baseProps}>
			<DatePicker currentDate={currentDate} onChange={onDateChange} startOfWeek={startOfWeek} />
		</BaseFieldset>
	);
}
