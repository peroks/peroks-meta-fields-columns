/**
 * WordPress dependencies
 */
import { RadioControl } from '@wordpress/components';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import { Convert } from '../convert';

export default function Field(props: FieldProps) {
	const { baseProps, metaArgs, metaKey, postMeta, setPostMeta } = props;

	return (
		<RadioControl
			{...baseProps}
			selected={Convert.toString(postMeta[metaKey], metaArgs.field.separator)}
			options={metaArgs.field.options || []}
			onChange={(value) => setPostMeta({ [metaKey]: value })}
		/>
	);
}
