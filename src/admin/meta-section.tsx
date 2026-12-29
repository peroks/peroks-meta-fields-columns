/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { Draft } from './draft';
import type { Choice, MetaSectionProps, ObjectType } from './types';
import { humanize } from './draft';
import { Check, Row, Section } from './form';

/**
 * The meta of a definition: the key, label and value type of new meta, or what a registered key has, and its post
 * types.
 */
export function MetaSection(props: MetaSectionProps) {
	const { draft, update, formData, registered, registration, isView } = props;
	const choicesByObject: Record<ObjectType, Choice[]> = {
		post: formData.post_types,
		term: formData.taxonomies,
		user: [],
	};
	const choices = choicesByObject[draft.object];
	const objectNames: Record<ObjectType, string> = {
		post: __('Post meta', 'peroks-meta-fields-columns'),
		term: __('Term meta', 'peroks-meta-fields-columns'),
		user: __('User meta', 'peroks-meta-fields-columns'),
	};

	// The headings say which kind of meta the settings are for.
	const title = {
		post: __('Post meta settings', 'peroks-meta-fields-columns'),
		term: __('Term meta settings', 'peroks-meta-fields-columns'),
		user: __('User meta settings', 'peroks-meta-fields-columns'),
	}[draft.object];

	// The post types or taxonomies a registered meta key is registered for, an empty list for all of them.
	const registeredSubtypes = (registration?.subtypes ?? []).filter(Boolean);
	const subtypeNames = (draft.isNew ? draft.subtypes : registeredSubtypes).map(
		(subtype) => choices.find((choice) => choice.value === subtype)?.label ?? subtype
	);

	const allSubtypes =
		'post' === draft.object
			? __('All post types', 'peroks-meta-fields-columns')
			: __('All taxonomies', 'peroks-meta-fields-columns');

	// A registered meta key keeps its own label and description. The fields are only open when it has none, since
	// the field has no label then.
	const hasRegisteredLabel = !!registration?.label;
	const hasRegisteredDescription = !!registration?.description;

	const setObject = (value: ObjectType) => {
		const type = formData.field_types.find((candidate) => candidate.name === draft.fieldType);
		const keepsType = type?.objects.includes(value);

		update({
			object: value,
			subtypes: [],
			fieldType: keepsType ? draft.fieldType : 'text',
			showInRest: 'post' === value,
		});
	};

	// A default typed for one value type can be saved as something else under another. A new type starts without one.
	const setMetaType = (value: Draft['metaType']) => update({ metaType: value, defaultValue: '' });

	// The label starts from the key, until it is typed in.
	const setKey = (value: string) => update({ key: value, ...(draft.labelTouched ? {} : { label: humanize(value) }) });

	const toggleSubtype = (value: string) =>
		update({
			subtypes: draft.subtypes.includes(value)
				? draft.subtypes.filter((item) => item !== value)
				: [...draft.subtypes, value],
		});

	return (
		<Section title={title} disabled={isView}>
			{draft.isNew && !draft.id && (
				<Row label={__('Meta type', 'peroks-meta-fields-columns')} htmlFor="peroks-meta-fields-columns-object">
					<select
						id="peroks-meta-fields-columns-object"
						value={draft.object}
						onChange={(event) => setObject(event.target.value as ObjectType)}
					>
						{(Object.keys(objectNames) as ObjectType[]).map((value) => (
							<option key={value} value={value}>
								{objectNames[value]}
							</option>
						))}
					</select>
				</Row>
			)}

			<Row label={__('Meta key', 'peroks-meta-fields-columns')} htmlFor="peroks-meta-fields-columns-key" required>
				<input
					id="peroks-meta-fields-columns-key"
					aria-required="true"
					type="text"
					className="regular-text code"
					value={draft.key}
					disabled={!!draft.id || !draft.isNew}
					onChange={(event) => setKey(event.target.value)}
				/>
				{draft.isNew && (
					<p className="description">
						{draft.id
							? __('The key cannot be changed after it is created.', 'peroks-meta-fields-columns')
							: __(
									'Lowercase letters, digits, hyphens and underscores. Do not start with an underscore: WordPress hides such keys. It cannot be changed after it is created.',
									'peroks-meta-fields-columns'
								)}
					</p>
				)}
				{registered && !draft.isNew && !registration && (
					<p className="peroks-meta-fields-columns-warning">
						{__('This meta key is not registered at the moment.', 'peroks-meta-fields-columns')}
					</p>
				)}
			</Row>

			{draft.isNew && (
				<>
					<Row
						label={__('Label', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-label"
						required
					>
						<input
							id="peroks-meta-fields-columns-label"
							aria-required="true"
							type="text"
							className="regular-text"
							value={draft.label}
							onChange={(event) => update({ label: event.target.value, labelTouched: true })}
						/>
						<p className="description">
							{__('Names the definition in the table and the field.', 'peroks-meta-fields-columns')}
						</p>
					</Row>
					<Row
						label={__('Value type', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-type"
					>
						<select
							id="peroks-meta-fields-columns-type"
							value={draft.metaType}
							onChange={(event) => setMetaType(event.target.value as Draft['metaType'])}
						>
							{(['string', 'integer', 'number', 'boolean', 'array'] as const).map((type) => (
								<option key={type} value={type}>
									{type}
								</option>
							))}
						</select>
					</Row>
					<Row
						label={__('Default value', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-default"
					>
						{'array' === draft.metaType && <span className="description">—</span>}
						{'boolean' === draft.metaType && (
							<select
								id="peroks-meta-fields-columns-default"
								value={draft.defaultValue}
								onChange={(event) => update({ defaultValue: event.target.value })}
							>
								<option value="">{__('None', 'peroks-meta-fields-columns')}</option>
								<option value="true">{__('Yes', 'peroks-meta-fields-columns')}</option>
								<option value="false">{__('No', 'peroks-meta-fields-columns')}</option>
							</select>
						)}
						{'array' !== draft.metaType && 'boolean' !== draft.metaType && (
							<input
								id="peroks-meta-fields-columns-default"
								type="text"
								className="regular-text"
								value={draft.defaultValue}
								onChange={(event) => update({ defaultValue: event.target.value })}
							/>
						)}
					</Row>
					<Row
						label={__('Description', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-description"
					>
						<input
							id="peroks-meta-fields-columns-description"
							type="text"
							className="large-text"
							value={draft.description}
							onChange={(event) => update({ description: event.target.value })}
						/>
					</Row>
					<Row label={__('REST API', 'peroks-meta-fields-columns')}>
						<Check
							id="peroks-meta-fields-columns-show-in-rest"
							checked={draft.showInRest}
							onChange={(checked) => update({ showInRest: checked })}
						>
							{__('Show in the REST API', 'peroks-meta-fields-columns')}
						</Check>
						<p className="description">
							{'post' === draft.object
								? __(
										'Needed by the block editor. Anyone who can read the post can read the value.',
										'peroks-meta-fields-columns'
									)
								: __(
										'Anyone who can read the term or user can read the value.',
										'peroks-meta-fields-columns'
									)}
						</p>
					</Row>
				</>
			)}

			{!draft.isNew && (
				<>
					<Row
						label={__('Value type', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-type"
					>
						<input
							id="peroks-meta-fields-columns-type"
							type="text"
							className="regular-text"
							value={registration?.type ?? ''}
							disabled
						/>
					</Row>
					<Row label={__('Label', 'peroks-meta-fields-columns')} htmlFor="peroks-meta-fields-columns-label">
						<input
							id="peroks-meta-fields-columns-label"
							type="text"
							className="regular-text"
							value={hasRegisteredLabel ? registration.label : draft.label}
							disabled={!registration || hasRegisteredLabel}
							onChange={(event) => update({ label: event.target.value })}
						/>
						{registration && !hasRegisteredLabel && (
							<p className="description">
								{__(
									'The registration has no label, so the field would have none.',
									'peroks-meta-fields-columns'
								)}
							</p>
						)}
					</Row>
					<Row
						label={__('Description', 'peroks-meta-fields-columns')}
						htmlFor="peroks-meta-fields-columns-description"
					>
						<input
							id="peroks-meta-fields-columns-description"
							type="text"
							className="large-text"
							value={hasRegisteredDescription ? registration.description : draft.description}
							disabled={!registration || hasRegisteredDescription}
							onChange={(event) => update({ description: event.target.value })}
						/>
					</Row>
				</>
			)}

			{choices.length > 0 && (
				<Row
					label={
						'post' === draft.object
							? __('Post types', 'peroks-meta-fields-columns')
							: __('Taxonomies', 'peroks-meta-fields-columns')
					}
					htmlFor={draft.isNew ? undefined : 'peroks-meta-fields-columns-subtypes'}
				>
					{draft.isNew ? (
						<fieldset>
							<legend className="screen-reader-text">
								{'post' === draft.object
									? __('Post types', 'peroks-meta-fields-columns')
									: __('Taxonomies', 'peroks-meta-fields-columns')}
							</legend>
							{choices
								.filter((choice) => !choice.internal)
								.map((choice) => (
									<Check
										key={choice.value}
										id={`peroks-meta-fields-columns-subtype-${choice.value}`}
										checked={draft.subtypes.includes(choice.value)}
										onChange={() => toggleSubtype(choice.value)}
									>
										{choice.label}
									</Check>
								))}
							<p className="description">
								{'post' === draft.object
									? __('Leave all unchecked for every post type.', 'peroks-meta-fields-columns')
									: __('Leave all unchecked for every taxonomy.', 'peroks-meta-fields-columns')}
							</p>
						</fieldset>
					) : (
						<input
							id="peroks-meta-fields-columns-subtypes"
							type="text"
							className="regular-text"
							disabled
							value={subtypeNames.length ? subtypeNames.join(', ') : allSubtypes}
						/>
					)}
				</Row>
			)}
		</Section>
	);
}
