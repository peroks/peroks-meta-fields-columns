/**
 * WordPress dependencies
 */
import { store as coreStore, useEntityRecords } from '@wordpress/core-data';
import { ComboboxControl } from '@wordpress/components';
import { dispatch, useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { FieldProps } from '../types';
import type { SearchResult } from './types';

// Register the WordPress Search entity so useEntityRecords can query /wp/v2/search.
// Runs once at module load.
dispatch(coreStore).addEntities([
	{
		kind: 'root',
		name: 'search',
		baseURL: '/wp/v2/search',
		label: __('Search', 'peroks-meta-fields-columns'),
	},
]);

export default function Field(props: FieldProps) {
	const { baseProps, metaKey, postMeta, setPostMeta } = props;
	const {
		post_type: postTypeProp,
		placeholder,
		...controlProps
	} = baseProps as typeof baseProps & { post_type?: string; placeholder?: string };
	const selected = Number(postMeta[metaKey] ?? 0);
	const [filterValue, setFilterValue] = useState('');

	const currentPostType = useSelect((select) => select(editorStore).getCurrentPostType() as string | undefined, []);

	// currentPostType is always defined in the block editor, but TypeScript
	// doesn't know that — fall back to the prop or the current type; never undefined.
	const postType = postTypeProp ?? (currentPostType as string);

	const { records: searchResults } = useEntityRecords<SearchResult>('root', 'search', {
		search: filterValue,
		type: 'post',
		subtype: postType,
		per_page: 20,
	});

	// Resolve the selected post's title for display before the user types.
	// Uses the same search entity/cache — no separate REST endpoint needed.
	// Guard: skip when nothing is selected (selected === 0).
	const { records: selectedResults } = useEntityRecords<SearchResult>(
		'root',
		'search',
		{ include: [selected], type: 'post', subtype: postType, per_page: 1 },
		{ enabled: selected > 0 }
	);

	const options = (searchResults ?? []).map((result) => ({
		value: String(result.id),
		label: decodeEntities(result.title),
	}));

	// Ensure the selected post is always present in the options list,
	// even when it does not appear in the current search results.
	if (selected > 0 && !options.some((o) => o.value === String(selected))) {
		const selectedTitle = decodeEntities(selectedResults?.[0]?.title ?? '') || `#${selected}`;
		options.unshift({ value: String(selected), label: selectedTitle });
	}

	return (
		<ComboboxControl
			{...controlProps}
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			value={selected > 0 ? String(selected) : null}
			options={options}
			onChange={(value) => setPostMeta({ [metaKey]: value !== null ? Number(value) : 0 })}
			onFilterValueChange={setFilterValue}
			placeholder={placeholder ?? __('Search…', 'peroks-meta-fields-columns')}
		/>
	);
}
