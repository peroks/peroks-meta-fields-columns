/**
 * External dependencies
 */
import type { ComponentProps } from 'react';

/**
 * WordPress dependencies
 */
import type { Element } from '@wordpress/element';
import { DateTimePicker } from '@wordpress/components';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import { BaseFieldset } from '../base-fieldset';
import { Convert } from '../convert';

export default function Field(props: FieldProps): Element {
	const { baseProps, metaArgs, metaKey, postMeta, setPostMeta } = props;
	const options = (metaArgs.field.attributes ?? {}) as ComponentProps<typeof DateTimePicker>;
	const { is12Hour = false, dateOrder = 'dmy', startOfWeek = 1 } = options;
	const stored = Convert.toString(postMeta[metaKey], metaArgs.field.separator);

	// The picker crashes the editor on a string that Date can't read, so only a readable one is passed on.
	const currentDate = Number.isFinite(Date.parse(stored)) ? stored : undefined;

	return (
		<BaseFieldset baseProps={baseProps}>
			<DateTimePicker
				currentDate={currentDate}
				onChange={(value) => setPostMeta({ [metaKey]: value ?? '' })}
				is12Hour={is12Hour}
				dateOrder={dateOrder}
				startOfWeek={startOfWeek}
			/>
		</BaseFieldset>
	);
}
