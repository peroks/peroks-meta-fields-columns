/**
 * External dependencies
 */
import type { ComponentProps } from 'react';

/**
 * WordPress dependencies
 */
import type { Element } from '@wordpress/element';
import { DateTimePicker } from '@wordpress/components';
import { getDate, getSettings } from '@wordpress/date';
import { _x } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import { BaseFieldset } from '../base-fieldset';
import { Convert } from '../convert';

type DateOrder = ComponentProps<typeof DateTimePicker>['dateOrder'];

export default function Field(props: FieldProps): Element {
	const { baseProps, metaArgs, metaKey, postMeta, setPostMeta } = props;
	const options = (metaArgs.field.attributes ?? {}) as ComponentProps<typeof DateTimePicker>;
	const settings = getSettings();

	// Like core's post date: a 12-hour clock when the site's time format has an "a" or "A" that isn't escaped.
	const hasAmPm = /(?<!\\)a/i.test(settings.formats.time.replaceAll('\\\\', ''));

	// The translators comment stays right before the call, or minifying drops it.
	const siteOrder =
		/* translators: Order of day, month, and year. Available formats are 'dmy', 'mdy', and 'ymd'. */ _x(
			'dmy',
			'date order',
			'peroks-meta-fields-columns'
		) as DateOrder;

	const { is12Hour = hasAmPm, dateOrder = siteOrder, startOfWeek = settings.l10n.startOfWeek } = options;
	const stored = Convert.toString(postMeta[metaKey], metaArgs.field.separator);

	// A value with an offset shows in the site's time, as a save stores it.
	const dateTime = Convert.toString(Convert.toSchema(stored, { format: 'date-time' }));

	// getDate() reads an empty value as now, and can't read a date that doesn't exist, i.e. 2026-02-30. The picker
	// crashes the editor on a value it can't read, so only a readable one is passed on.
	const isReadable = Boolean(dateTime) && Number.isFinite(getDate(dateTime).getTime());
	const currentDate = isReadable ? dateTime : undefined;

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
