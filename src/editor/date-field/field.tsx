/**
 * External dependencies
 */
import type { ComponentProps } from 'react';

/**
 * WordPress dependencies
 */
import type { Element } from '@wordpress/element';
import { DatePicker } from '@wordpress/components';
import { getDate, getSettings } from '@wordpress/date';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import { BaseFieldset } from '../base-fieldset';
import { Convert } from '../convert';

export default function Field(props: FieldProps): Element {
	const { baseProps, metaArgs, metaKey, postMeta, setPostMeta } = props;
	const options = (metaArgs.field.attributes ?? {}) as ComponentProps<typeof DatePicker>;
	const { startOfWeek = getSettings().l10n.startOfWeek } = options;
	const stored = Convert.toString(postMeta[metaKey], metaArgs.field.separator);
	const day = Convert.toString(Convert.toSchema(stored, { format: 'date' }));

	// getDate() reads an empty value as now, and can't read a date that doesn't exist, i.e. 2026-02-30. The picker
	// crashes the editor on a value it can't read, so only a readable one is passed on.
	const isReadable = Boolean(day) && Number.isFinite(getDate(day).getTime());

	// Like core's pickers, this one gets a date with a time: given a date alone, it can show the day before.
	const currentDate = isReadable ? `${day}T00:00:00` : undefined;

	// The picker emits a date and time. Like <input type="date">, the field stores only the date.
	const onDateChange = (date: string) => setPostMeta({ [metaKey]: date.slice(0, 10) });

	return (
		<BaseFieldset baseProps={baseProps}>
			<DatePicker currentDate={currentDate} onChange={onDateChange} startOfWeek={startOfWeek} />
		</BaseFieldset>
	);
}
