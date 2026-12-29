/**
 * WordPress dependencies
 */
import { Button, Spinner } from '@wordpress/components';
import { useEffect, useMemo, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type {
	ColumnDefinition,
	Definition,
	Filter,
	FormData,
	ListRow,
	ListScreenProps,
	ObjectType,
	RegisteredKey,
	Route,
	Sort,
	SortBy,
	SortHeaderProps,
} from './types';
import { errorMessage, runAbility } from './ability';
import { RouteLink } from './route-link';
import { useFormData } from './use-form-data';

/** The labels of the object types, used in the filter links, the Add new menu and the Meta column. */
function objectLabels(): Record<ObjectType, string> {
	return {
		post: __('Post meta', 'peroks-meta-fields-columns'),
		term: __('Term meta', 'peroks-meta-fields-columns'),
		user: __('User meta', 'peroks-meta-fields-columns'),
	};
}

/** Describes where a row applies: the object type, and the post types or taxonomies, or all of them. */
function scopeText(row: ListRow, formData: FormData | null): [string, string] {
	const objectLabel = objectLabels()[row.object];

	if ('user' === row.object) {
		return [objectLabel, ''];
	}

	const choices = 'post' === row.object ? formData?.post_types : formData?.taxonomies;
	const names = row.subtypes.map((subtype) => choices?.find((choice) => choice.value === subtype)?.label ?? subtype);

	if (names.length) {
		return [objectLabel, names.join(', ')];
	}

	const all =
		'post' === row.object
			? __('All post types', 'peroks-meta-fields-columns')
			: __('All taxonomies', 'peroks-meta-fields-columns');

	return [objectLabel, all];
}

/** A lock that marks a field or column that code defines. */
function CodeLock() {
	const text = __('Defined in code.', 'peroks-meta-fields-columns');

	return (
		<span className="peroks-meta-fields-columns-lock" title={text}>
			<span className="dashicons dashicons-lock" aria-hidden="true" />
			<span className="screen-reader-text">{text}</span>
		</span>
	);
}

/** The column options of a definition as words, i.e. `sortable` and `searchable`. */
function columnFlags(column: ColumnDefinition | null): string[] {
	const flags: string[] = [];

	if (column?.sortable) {
		flags.push(__('sortable', 'peroks-meta-fields-columns'));
	}

	if (column?.searchable) {
		flags.push(__('searchable', 'peroks-meta-fields-columns'));
	}

	if (column?.hidden) {
		flags.push(__('hidden', 'peroks-meta-fields-columns'));
	}
	return flags;
}

/** The label of a field type, or the type name itself when the screen doesn't know it. */
function fieldLabel(type: string, formData: FormData | null): string {
	return formData?.field_types.find((fieldType) => fieldType.name === type)?.label ?? type;
}

/** A column header that sorts the table, marked up like core's sortable headers. */
function SortHeader(props: SortHeaderProps) {
	const { id, label, sort, onSort, primary } = props;
	const isSorted = sort.by === id;
	const ariaSort = { asc: 'ascending', desc: 'descending' } as const;
	let className = 'manage-column sortable';

	className += isSorted ? ` sorted ${sort.dir}` : ' asc';

	if (primary) {
		className += ' column-primary';
	}

	return (
		<th scope="col" className={className} aria-sort={isSorted ? ariaSort[sort.dir] : undefined}>
			{/* eslint-disable-next-line jsx-a11y/anchor-is-valid */}
			<a
				href="#"
				onClick={(event) => {
					event.preventDefault();
					onSort(id);
				}}
			>
				<span>{label}</span>
				<span className="sorting-indicators">
					<span className="sorting-indicator asc" aria-hidden="true" />
					<span className="sorting-indicator desc" aria-hidden="true" />
				</span>
			</a>
		</th>
	);
}

/** The table of fields and columns, from definitions and code, with search, filter, row actions and bulk delete. */
export function ListScreen(props: ListScreenProps) {
	const { navigate, notify } = props;
	const { data: formData } = useFormData();
	const [items, setItems] = useState<Definition[] | null>(null);
	const [registered, setRegistered] = useState<RegisteredKey[] | null>(null);
	const [error, setError] = useState('');
	const [filter, setFilter] = useState<Filter>('all');
	const [search, setSearch] = useState('');
	const [sort, setSort] = useState<Sort>({ by: 'label', dir: 'asc' });
	const [selected, setSelected] = useState<string[]>([]);
	const [bulkAction, setBulkAction] = useState('');
	const [source, setSource] = useState('');
	const [busy, setBusy] = useState(false);
	const [expanded, setExpanded] = useState<string[]>([]);

	const load = () =>
		runAbility<{ items: Definition[] }>('list-definitions')
			.then((result) => setItems(result.items))
			.catch((e: unknown) => setError(errorMessage(e)));

	useEffect(() => {
		load();
		runAbility<{ items: RegisteredKey[] }>('list-registered')
			.then((result) => setRegistered(result.items))
			.catch((e: unknown) => setError(errorMessage(e)));
	}, []);

	const labels = objectLabels();

	// The rows: the definitions, then the meta keys that code registers with a field or a column. Code wins, so a field
	// or column that the registration defines is the one shown, else the definition's.
	const rows = useMemo(() => {
		const defined = (items ?? []).map((item): ListRow => {
			const code = registered?.find((key) => key.object === item.object && key.key === item.key);
			const ownField = item.field ? fieldLabel(item.field.type, formData) : '';

			return {
				id: item.id,
				object: item.object,
				key: item.key,
				label: code?.label || item.label || item.key,
				subtypes: item.subtypes,
				field: code?.field?.label || ownField,
				fieldInCode: Boolean(code?.field),
				column: code?.column ?? item.column,
				columnInCode: Boolean(code?.column),
				definition: item,
			};
		});

		const isDefined = (key: RegisteredKey) =>
			defined.some((row) => row.object === key.object && row.key === key.key);
		const inCode = (registered ?? []).filter((key) => (key.field || key.column) && !isDefined(key));
		const codeRows = inCode.map((key): ListRow => ({
			id: `${key.object}|${key.key}`,
			object: key.object,
			key: key.key,
			label: key.label || key.key,
			subtypes: key.subtypes.filter(Boolean),
			field: key.field?.label ?? '',
			fieldInCode: Boolean(key.field),
			column: key.column,
			columnInCode: Boolean(key.column),
		}));

		return [...defined, ...codeRows];
	}, [items, registered, formData]);

	const counts = useMemo(() => {
		const result = { all: rows.length, post: 0, term: 0, user: 0 };
		rows.forEach((row) => result[row.object]++);
		return result;
	}, [rows]);

	// The registered meta keys that have no row yet: no field, no column and no definition.
	const candidates = useMemo(
		() => (registered ?? []).filter((key) => !rows.some((row) => row.object === key.object && row.key === key.key)),
		[registered, rows]
	);

	const visible = useMemo(() => {
		const term = search.trim().toLowerCase();
		const values: Record<SortBy, (row: ListRow) => string> = {
			label: (row) => row.label,
			key: (row) => row.key,
			meta: (row) => scopeText(row, formData).join(' '),
			field: (row) => row.field,
			column: (row) => (row.column ? '1' : '0'),
		};

		return rows
			.filter((row) => {
				const text = [row.label, row.key, values.field(row)].join(' ').toLowerCase();
				return ('all' === filter || row.object === filter) && (!term || text.includes(term));
			})
			.sort((a, b) => values[sort.by](a).localeCompare(values[sort.by](b)) * ('asc' === sort.dir ? 1 : -1));
	}, [rows, filter, search, sort, formData]);

	// Only definitions can be selected, and only the rows that are shown are acted on: a selection made before the
	// filter or search changed may hold hidden rows.
	const selectable = visible.filter((row) => row.definition);
	const selectedVisible = selected.filter((id) => selectable.some((row) => row.id === id));
	const allSelected = selectable.length > 0 && selectedVisible.length === selectable.length;

	const toggleAll = () => setSelected(allSelected ? [] : selectable.map((row) => row.id));
	const toggleOne = (id: string) =>
		setSelected((current) => (current.includes(id) ? current.filter((value) => value !== id) : [...current, id]));
	const toggleRow = (id: string) =>
		setExpanded((current) => (current.includes(id) ? current.filter((value) => value !== id) : [...current, id]));
	const sortBy = (by: SortBy) =>
		setSort((current) => ({ by, dir: current.by === by && 'asc' === current.dir ? 'desc' : 'asc' }));

	// Adds a definition for the chosen registered meta key, or for a new meta key.
	const add = () => {
		const [object, ...rest] = source.split('|');
		const key = rest.join('|');

		if (key) {
			navigate({ view: 'new', id: '', object: object as ObjectType, key });
		} else {
			navigate({ view: 'new', id: '' });
		}
	};

	const remove = async (ids: string[]) => {
		const message =
			1 === ids.length
				? __(
						'Delete this definition? Meta values that are already stored are kept.',
						'peroks-meta-fields-columns'
					)
				: sprintf(
						/* translators: %d: the number of definitions. */
						__(
							'Delete %d definitions? Meta values that are already stored are kept.',
							'peroks-meta-fields-columns'
						),
						ids.length
					);

		// A destructive action deserves the native, blocking confirmation.
		// eslint-disable-next-line no-alert
		if (!window.confirm(message)) {
			return;
		}

		setBusy(true);

		try {
			for (const id of ids) {
				await runAbility('delete-definition', { id });
			}
			setSelected([]);
			setBulkAction('');
			notify('success', __('Deleted.', 'peroks-meta-fields-columns'));
			await load();
		} catch (e) {
			notify('error', errorMessage(e));
		} finally {
			setBusy(false);
		}
	};

	const duplicate = async (item: Definition) => {
		setBusy(true);

		try {
			const { id: _id, ...rest } = item;
			const copy = await runAbility<Definition>('create-definition', {
				...rest,
				key: `${item.key}_copy`,
				label: sprintf(
					/* translators: %s: the label of the definition that is copied. */
					__('%s (copy)', 'peroks-meta-fields-columns'),
					item.label
				),
			});

			navigate({ view: 'edit', id: copy.id });
		} catch (e) {
			notify('error', errorMessage(e));
		} finally {
			setBusy(false);
		}
	};

	const filters: Filter[] = ['all', 'post', 'term', 'user'];

	/** The bulk actions, shown above and below the table when it has rows, like core's list tables. */
	const bulkActions = (position: 'top' | 'bottom') =>
		selectable.length > 0 && (
			<div className="alignleft actions bulkactions">
				<label className="screen-reader-text" htmlFor={`peroks-meta-fields-columns-bulk-${position}`}>
					{__('Bulk actions', 'peroks-meta-fields-columns')}
				</label>
				<select
					id={`peroks-meta-fields-columns-bulk-${position}`}
					value={bulkAction}
					onChange={(event) => setBulkAction(event.target.value)}
				>
					<option value="">{__('Bulk actions', 'peroks-meta-fields-columns')}</option>
					<option value="delete">{__('Delete', 'peroks-meta-fields-columns')}</option>
				</select>{' '}
				<button
					type="button"
					className="button action"
					disabled={busy || !selectedVisible.length || 'delete' !== bulkAction}
					onClick={() => remove(selectedVisible)}
				>
					{__('Apply', 'peroks-meta-fields-columns')}
				</button>
			</div>
		);

	return (
		<>
			<div className="peroks-meta-fields-columns-actions">
				<Button variant="primary" onClick={add}>
					{__('Add new', 'peroks-meta-fields-columns')}
				</Button>
				<select
					aria-label={__('Meta key for the new definition', 'peroks-meta-fields-columns')}
					value={source}
					onChange={(event) => setSource(event.target.value)}
				>
					<option value="">{__('Create new meta key', 'peroks-meta-fields-columns')}</option>
					{(Object.keys(labels) as ObjectType[]).map((object) => {
						const group = candidates.filter((candidate) => candidate.object === object);

						return (
							group.length > 0 && (
								<optgroup key={object} label={labels[object]}>
									{group.map((candidate) => (
										<option key={candidate.key} value={`${object}|${candidate.key}`}>
											{candidate.key} ({candidate.type})
										</option>
									))}
								</optgroup>
							)
						);
					})}
				</select>
			</div>

			{error && <p className="peroks-meta-fields-columns-error">{error}</p>}
			{(!items || !registered) && !error && <Spinner />}

			{items && registered && (
				<>
					<ul className="subsubsub">
						{filters.map((value) => (
							<li key={value}>
								<Button
									variant="link"
									onClick={() => setFilter(value)}
									aria-current={filter === value ? 'page' : undefined}
								>
									{'all' === value ? __('All', 'peroks-meta-fields-columns') : labels[value]}
									<span className="count">({counts[value]})</span>
								</Button>
							</li>
						))}
					</ul>

					<div className="tablenav top">
						{bulkActions('top')}
						<div className="alignright">
							<label className="screen-reader-text" htmlFor="peroks-meta-fields-columns-search">
								{__('Search fields and columns', 'peroks-meta-fields-columns')}
							</label>
							<input
								type="search"
								id="peroks-meta-fields-columns-search"
								placeholder={__('Search', 'peroks-meta-fields-columns')}
								value={search}
								onChange={(event) => setSearch(event.target.value)}
							/>
						</div>
					</div>

					<table className="wp-list-table widefat fixed striped table-view-list">
						<thead>
							<tr>
								<td className="manage-column column-cb check-column">
									<input
										type="checkbox"
										checked={allSelected}
										onChange={toggleAll}
										aria-label={__('Select all', 'peroks-meta-fields-columns')}
									/>
								</td>
								<SortHeader
									id="label"
									label={__('Label', 'peroks-meta-fields-columns')}
									sort={sort}
									onSort={sortBy}
									primary
								/>
								<SortHeader
									id="key"
									label={__('Key', 'peroks-meta-fields-columns')}
									sort={sort}
									onSort={sortBy}
								/>
								<SortHeader
									id="meta"
									label={__('Meta', 'peroks-meta-fields-columns')}
									sort={sort}
									onSort={sortBy}
								/>
								<SortHeader
									id="field"
									label={__('Field', 'peroks-meta-fields-columns')}
									sort={sort}
									onSort={sortBy}
								/>
								<SortHeader
									id="column"
									label={__('Column', 'peroks-meta-fields-columns')}
									sort={sort}
									onSort={sortBy}
								/>
							</tr>
						</thead>
						<tbody>
							{!visible.length && (
								<tr className="no-items">
									<td className="colspanchange" colSpan={6}>
										{rows.length
											? __('No fields or columns match.', 'peroks-meta-fields-columns')
											: __(
													'No fields or columns yet. Use Add new to define the first one.',
													'peroks-meta-fields-columns'
												)}
									</td>
								</tr>
							)}
							{visible.map((row) => {
								const { definition } = row;
								const [objectName, subtypeNames] = scopeText(row, formData);
								const flags = columnFlags(row.column);

								// Meta registered in code with both a field and a column has nothing to change.
								const route: Route = definition
									? { view: 'edit', id: row.id }
									: { view: 'new', id: '', object: row.object, key: row.key };
								const isView = row.fieldInCode && row.columnInCode;
								const editLabel = isView
									? __('View', 'peroks-meta-fields-columns')
									: __('Edit', 'peroks-meta-fields-columns');

								return (
									<tr key={row.id} className={expanded.includes(row.id) ? 'is-expanded' : undefined}>
										<th scope="row" className="check-column">
											{definition && (
												<input
													type="checkbox"
													checked={selected.includes(row.id)}
													onChange={() => toggleOne(row.id)}
													aria-label={sprintf(
														/* translators: %s: the label of a definition. */
														__('Select %s', 'peroks-meta-fields-columns'),
														row.label
													)}
												/>
											)}
										</th>
										<td className="column-primary">
											<strong>
												<RouteLink route={route} navigate={navigate} className="row-title">
													{row.label}
												</RouteLink>
											</strong>
											<div className="row-actions visible">
												<RouteLink route={route} navigate={navigate}>
													{editLabel}
												</RouteLink>
												{definition && (
													<>
														{definition.meta && (
															<>
																{' | '}
																<Button
																	variant="link"
																	disabled={busy}
																	onClick={() => duplicate(definition)}
																>
																	{__('Duplicate', 'peroks-meta-fields-columns')}
																</Button>
															</>
														)}
														{' | '}
														<Button
															variant="link"
															isDestructive
															disabled={busy}
															onClick={() => remove([row.id])}
														>
															{__('Delete', 'peroks-meta-fields-columns')}
														</Button>
													</>
												)}
											</div>
											{/* On narrow screens core shows only this cell. Its script only binds to tables that exist when the page loads. */}
											<button
												type="button"
												className="toggle-row"
												onClick={() => toggleRow(row.id)}
											>
												<span className="screen-reader-text">
													{__('Show more details', 'peroks-meta-fields-columns')}
												</span>
											</button>
										</td>
										<td data-colname={__('Key', 'peroks-meta-fields-columns')}>
											<code>{row.key}</code>
										</td>
										<td data-colname={__('Meta', 'peroks-meta-fields-columns')}>
											{objectName}
											<br />
											<span className="peroks-meta-fields-columns-muted">{subtypeNames}</span>
										</td>
										<td data-colname={__('Field', 'peroks-meta-fields-columns')}>
											{row.field || '—'}
											{row.fieldInCode && <CodeLock />}
										</td>
										<td data-colname={__('Column', 'peroks-meta-fields-columns')}>
											{row.column ? __('Yes', 'peroks-meta-fields-columns') : '—'}
											{flags.length > 0 && (
												<span className="peroks-meta-fields-columns-muted">
													{' '}
													({flags.join(', ')})
												</span>
											)}
											{row.columnInCode && <CodeLock />}
										</td>
									</tr>
								);
							})}
						</tbody>
					</table>
					<div className="tablenav bottom">
						{bulkActions('bottom')}
						<div className="tablenav-pages one-page">
							<span className="displaying-num">
								{sprintf(
									/* translators: %s: the number of definitions. */
									_n('%s item', '%s items', visible.length, 'peroks-meta-fields-columns'),
									String(visible.length)
								)}
							</span>
						</div>
					</div>
				</>
			)}
		</>
	);
}
