/**
 * WordPress dependencies
 */
import { Button, Spinner } from '@wordpress/components';
import { useEffect, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { Draft } from './draft';
import type { Definition, EditScreenProps, RegisteredKey, Route } from './types';
import { errorMessage, runAbility } from './ability';
import { ColumnSection } from './column-section';
import { columnDraft, emptyDraft, fieldDraft, toCopy, toDefinition, toDraft } from './draft';
import { FieldSection } from './field-section';
import { MetaSection } from './meta-section';
import { setLeaveGuard } from './router';
import { useFormData } from './use-form-data';

/** The form to add or change one definition: its meta, its field and its column. */
export function EditScreen(props: EditScreenProps) {
	const { route, navigate, notify } = props;
	const { data: formData, error: formError } = useFormData();
	const isEditing = 'edit' === route.view;

	// Whether a definition uses a registered meta key or defines a new one is decided when it is added, never later.
	const [draft, setDraft] = useState<Draft | null>(() =>
		route.id
			? null
			: {
					...emptyDraft(),
					isNew: !route.key,
					object: route.object ?? 'post',
					key: route.key ?? '',
					labelTouched: !!route.key,
				}
	);
	const [initial, setInitial] = useState(() => (route.id ? '' : JSON.stringify(draft)));
	const [registered, setRegistered] = useState<RegisteredKey[] | null>(null);
	const [loadError, setLoadError] = useState('');
	const [saving, setSaving] = useState(false);

	// Loads the definition that is edited, or the one that a new definition is a copy of.
	useEffect(() => {
		if (route.id) {
			runAbility<Definition>('get-definition', { id: route.id })
				.then((definition) => {
					const loaded = isEditing ? toDraft(definition) : toCopy(definition);

					setDraft(loaded);
					setInitial(JSON.stringify(loaded));
				})
				.catch((e: unknown) => setLoadError(errorMessage(e)));
		}
	}, [isEditing, route.id]);

	const isDirty = !!draft && JSON.stringify(draft) !== initial;

	const leaveMessage = __('Leave without saving? Your changes will be lost.', 'peroks-meta-fields-columns');

	// Warns before the page is left with unsaved changes.
	useEffect(() => {
		const onBeforeUnload = (event: BeforeUnloadEvent) => {
			if (isDirty) {
				event.preventDefault();
			}
		};

		window.addEventListener('beforeunload', onBeforeUnload);
		return () => window.removeEventListener('beforeunload', onBeforeUnload);
	}, [isDirty]);

	// The browser's Back and Forward buttons don't reload the page either, so they ask too.
	useEffect(() => {
		// eslint-disable-next-line no-alert
		setLeaveGuard(isDirty ? () => window.confirm(leaveMessage) : null);
		return () => setLeaveGuard(null);
	}, [isDirty, leaveMessage]);

	// Loads the meta keys registered by code for the object type of a definition that uses one.
	const object = draft?.object;
	const isNewMeta = draft?.isNew;

	useEffect(() => {
		if (object && false === isNewMeta) {
			runAbility<{ items: RegisteredKey[] }>('list-registered', { object })
				.then((result) => setRegistered(result.items))
				.catch((e: unknown) => notify('error', errorMessage(e)));
		}
	}, [object, isNewMeta, notify]);

	const registration = registered?.find((item) => item.key === draft?.key);

	// The field types that work for the object type and can store the value type, the chosen one for a new meta key
	// and the registered one for an existing key.
	const metaType = draft?.metaType;
	const fieldTypes = useMemo(() => {
		const valueType = isNewMeta ? metaType : registration?.type;

		return (formData?.field_types ?? []).filter((type) => {
			const worksForObject = !object || type.objects.includes(object);
			const storesValueType = !valueType || (type.types as string[]).includes(valueType);
			return worksForObject && storesValueType;
		});
	}, [formData, object, isNewMeta, metaType, registration]);

	// A select shows its first option when the chosen one is gone, so the draft has to follow: a value type that
	// the field type cannot store leaves it out of the list.
	const hasField = draft?.hasField;
	const fieldTypeName = draft?.fieldType;

	useEffect(() => {
		const isListed = fieldTypes.some((type) => type.name === fieldTypeName);

		if (hasField && fieldTypes.length && !isListed) {
			setDraft((current) => (current ? { ...current, fieldType: fieldTypes[0].name, attributes: {} } : current));
		}
	}, [hasField, fieldTypeName, fieldTypes]);

	// The block editor can only show a field of post meta that is in the REST API, so there is no field without it.
	const isRestOff =
		'post' === draft?.object && (isNewMeta ? !draft?.showInRest : !!registration && !registration.show_in_rest);

	useEffect(() => {
		if (isRestOff && hasField) {
			setDraft((current) => (current ? { ...current, hasField: false } : current));
		}
	}, [isRestOff, hasField]);

	if (loadError || formError) {
		return <p className="peroks-meta-fields-columns-error">{loadError || formError}</p>;
	}

	if (!draft || !formData) {
		return <Spinner />;
	}

	const update = (patch: Partial<Draft>) => setDraft((current) => (current ? { ...current, ...patch } : current));

	// Code wins: a field or column that the registration defines is shown as it is, read-only, and the definition holds
	// none of it.
	const codeField = registration?.field ?? null;
	const codeColumn = registration?.column ?? null;
	const shown: Draft = {
		...draft,
		...(codeField && fieldDraft(codeField)),
		...(codeColumn && columnDraft(codeColumn)),
	};

	// The post types or taxonomies a registered meta key is registered for, an empty list for all of them.
	const registeredSubtypes = (registration?.subtypes ?? []).filter(Boolean);

	const save = async (event: React.FormEvent) => {
		event.preventDefault();
		setSaving(true);

		try {
			const definition = toDefinition(draft, formData.field_types);
			const subtypes = !draft.isNew && !draft.id ? { subtypes: registeredSubtypes } : {};

			// Code wins: the definition holds none of what the registration defines.
			const input = {
				...definition,
				field: codeField ? null : definition.field,
				column: codeColumn ? null : definition.column,
				...subtypes,
			};

			if (draft.id) {
				const saved = await runAbility<Definition>('update-definition', input as Record<string, unknown>);
				const loaded = toDraft(saved);

				setDraft(loaded);
				setInitial(JSON.stringify(loaded));
				notify('success', __('Saved.', 'peroks-meta-fields-columns'));
			} else {
				const saved = await runAbility<Definition>('create-definition', input as Record<string, unknown>);

				navigate(
					{ view: 'edit', id: saved.id },
					{ status: 'success', message: __('Created.', 'peroks-meta-fields-columns') }
				);
			}
		} catch (e) {
			notify('error', errorMessage(e));
		} finally {
			setSaving(false);
		}
	};

	const remove = async () => {
		const message = __(
			'Delete this definition? Meta values that are already stored are kept.',
			'peroks-meta-fields-columns'
		);

		// A destructive action deserves the native, blocking confirmation.
		// eslint-disable-next-line no-alert
		if (!window.confirm(message)) {
			return;
		}

		try {
			await runAbility('delete-definition', { id: draft.id });
			navigate(
				{ view: 'list', id: '' },
				{ status: 'success', message: __('Deleted.', 'peroks-meta-fields-columns') }
			);
		} catch (e) {
			notify('error', errorMessage(e));
		}
	};

	const listRoute: Route = { view: 'list', id: '' };

	// Leaving through the link doesn't reload the page, so the browser's own warning never fires.
	const leave = () => {
		// eslint-disable-next-line no-alert
		if (!isDirty || window.confirm(leaveMessage)) {
			navigate(listRoute);
		}
	};

	// A key whose field and column are both in code has nothing to change.
	const isView = Boolean(codeField && codeColumn);
	let title: string = __('Add field and column', 'peroks-meta-fields-columns');

	if (draft.id || codeField || codeColumn) {
		title = __('Edit field and column', 'peroks-meta-fields-columns');
	}

	if (isView) {
		title = __('View field and column', 'peroks-meta-fields-columns');
	}

	return (
		<form onSubmit={save}>
			<Button variant="link" onClick={leave} className="peroks-meta-fields-columns-back">
				{__('← All fields and columns', 'peroks-meta-fields-columns')}
			</Button>
			<h1>{title}</h1>

			<MetaSection
				draft={draft}
				update={update}
				formData={formData}
				registered={registered}
				registration={registration}
				isView={isView}
			/>

			<FieldSection
				draft={shown}
				update={update}
				formData={formData}
				fieldTypes={fieldTypes}
				isRestOff={isRestOff}
				codeField={codeField}
			/>

			<ColumnSection draft={shown} update={update} isInCode={Boolean(codeColumn)} />

			<p className="submit">
				{!isView && (
					<Button type="submit" variant="primary" isBusy={saving} disabled={saving || !draft.key}>
						{draft.id
							? __('Save changes', 'peroks-meta-fields-columns')
							: __('Create', 'peroks-meta-fields-columns')}
					</Button>
				)}{' '}
				{draft.id && (
					<Button variant="secondary" isDestructive onClick={remove}>
						{sprintf(
							/* translators: %s: the meta key of the definition. */
							__('Delete %s', 'peroks-meta-fields-columns'),
							draft.key
						)}
					</Button>
				)}
			</p>
		</form>
	);
}
