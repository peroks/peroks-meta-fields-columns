/**
 * WordPress dependencies
 */
import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { FieldSectionProps } from './types';
import { Check, Row, Section } from './form';

/** The labels of the attributes a field type accepts. */
function attributeLabel(name: string): string {
	const labels: Record<string, string> = {
		accept: __('Accepted file types', 'peroks-meta-fields-columns'),
		enableAlpha: __('Alpha channel', 'peroks-meta-fields-columns'),
		max: __('Maximum', 'peroks-meta-fields-columns'),
		min: __('Minimum', 'peroks-meta-fields-columns'),
		placeholder: __('Placeholder', 'peroks-meta-fields-columns'),
		post_type: __('Post type', 'peroks-meta-fields-columns'),
		rows: __('Rows', 'peroks-meta-fields-columns'),
		step: __('Step', 'peroks-meta-fields-columns'),
	};

	return labels[name] ?? name;
}

/** The field of a definition: its type, priority, attributes and options. */
export function FieldSection(props: FieldSectionProps) {
	const { draft, update, formData, fieldTypes, isRestOff, codeField } = props;
	const isInCode = Boolean(codeField);
	const fieldType = formData.field_types.find((type) => type.name === draft.fieldType);

	// The field type of a registration is listed even if the screen doesn't offer it for this meta key.
	const typeChoices = fieldTypes.map(({ name, label }) => ({ name, label }));

	if (codeField && !typeChoices.some((choice) => choice.name === codeField.type)) {
		typeChoices.push({ name: codeField.type, label: codeField.label });
	}

	const setAttribute = (name: string, value: string | boolean) =>
		update({ attributes: { ...draft.attributes, [name]: value } });

	const setOption = (index: number, patch: Partial<{ value: string; label: string }>) =>
		update({
			options: draft.options.map((option, position) => (position === index ? { ...option, ...patch } : option)),
		});

	return (
		<Section title={__('Field settings', 'peroks-meta-fields-columns')} disabled={isInCode}>
			<Row label={__('Show field', 'peroks-meta-fields-columns')}>
				<Check
					id="peroks-meta-fields-columns-has-field"
					checked={draft.hasField}
					disabled={isRestOff}
					onChange={(checked) => update({ hasField: checked })}
				>
					{__('Show a field on the edit screen', 'peroks-meta-fields-columns')}
				</Check>
				{isRestOff && (
					<p className="description">
						{__(
							'The block editor needs the meta key in the REST API to show a field.',
							'peroks-meta-fields-columns'
						)}
					</p>
				)}
				{isInCode && <p className="description">{__('Defined in code.', 'peroks-meta-fields-columns')}</p>}
			</Row>

			{draft.hasField && (
				<>
					<Row
						label={__('Field type', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-field-type"
						required
					>
						<select
							id="peroks-meta-fields-columns-field-type"
							value={draft.fieldType}
							onChange={(event) => update({ fieldType: event.target.value, attributes: {} })}
						>
							{typeChoices.map((choice) => (
								<option key={choice.name} value={choice.name}>
									{choice.label}
								</option>
							))}
						</select>
						{!fieldTypes.length && (
							<p className="peroks-meta-fields-columns-warning">
								{__(
									'No field type can store the value type of this meta key.',
									'peroks-meta-fields-columns'
								)}
							</p>
						)}
					</Row>
					<Row
						label={__('Priority', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-priority"
					>
						<input
							id="peroks-meta-fields-columns-priority"
							type="number"
							className="small-text"
							value={draft.priority}
							onChange={(event) => update({ priority: event.target.value })}
						/>
						<p className="description">{__('Lower numbers come first.', 'peroks-meta-fields-columns')}</p>
					</Row>

					{Object.entries(fieldType?.attributes ?? {}).map(([name, type]) => {
						const value = draft.attributes[name];

						return (
							<Row
								key={name}
								label={attributeLabel(name)}
								htmlFor={`peroks-meta-fields-columns-attr-${name}`}
							>
								{'boolean' === type && (
									<input
										id={`peroks-meta-fields-columns-attr-${name}`}
										type="checkbox"
										checked={!!value}
										onChange={(event) => setAttribute(name, event.target.checked)}
									/>
								)}
								{'boolean' !== type && 'post_type' === name && (
									<select
										id={`peroks-meta-fields-columns-attr-${name}`}
										value={String(value ?? '')}
										onChange={(event) => setAttribute(name, event.target.value)}
									>
										<option value="">{__('Default', 'peroks-meta-fields-columns')}</option>
										{formData.post_types.map((choice) => (
											<option key={choice.value} value={choice.value}>
												{choice.label}
											</option>
										))}
									</select>
								)}
								{'boolean' !== type && 'post_type' !== name && (
									<input
										id={`peroks-meta-fields-columns-attr-${name}`}
										type={'number' === type ? 'number' : 'text'}
										className="regular-text"
										value={String(value ?? '')}
										onChange={(event) => setAttribute(name, event.target.value)}
									/>
								)}
							</Row>
						);
					})}

					{fieldType?.options && (
						<Row label={__('Options', 'peroks-meta-fields-columns')} required>
							{draft.options.map((option, index) => (
								<p key={index} className="peroks-meta-fields-columns-option">
									<input
										type="text"
										aria-label={__('Value', 'peroks-meta-fields-columns')}
										placeholder={__('Value', 'peroks-meta-fields-columns')}
										value={option.value}
										onChange={(event) => setOption(index, { value: event.target.value })}
									/>{' '}
									<input
										type="text"
										aria-label={__('Label', 'peroks-meta-fields-columns')}
										placeholder={__('Label', 'peroks-meta-fields-columns')}
										value={option.label}
										onChange={(event) => setOption(index, { label: event.target.value })}
									/>{' '}
									<Button
										variant="link"
										isDestructive
										onClick={() =>
											update({
												options: draft.options.filter((_, position) => position !== index),
											})
										}
									>
										{__('Remove', 'peroks-meta-fields-columns')}
									</Button>
								</p>
							))}
							<Button
								variant="secondary"
								onClick={() => update({ options: [...draft.options, { value: '', label: '' }] })}
							>
								{__('Add option', 'peroks-meta-fields-columns')}
							</Button>
						</Row>
					)}
				</>
			)}
		</Section>
	);
}
