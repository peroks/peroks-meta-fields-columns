/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { TabsProps, View } from './types';
import { RouteLink } from './route-link';

/** The tabs of the meta definition screen, in core's tab style. They are links to the views, not tabs of one page. */
export function Tabs(props: TabsProps) {
	const { route, navigate } = props;
	const tabs: { view: View; label: string }[] = [
		{ view: 'list', label: __('Fields and columns', 'peroks-meta-fields-columns') },
		{ view: 'import-export', label: __('Import / export', 'peroks-meta-fields-columns') },
		{ view: 'settings', label: __('Settings', 'peroks-meta-fields-columns') },
	];

	return (
		<nav className="nav-tab-wrapper wp-clearfix" aria-label={__('Sections', 'peroks-meta-fields-columns')}>
			{tabs.map((tab) => {
				const current = tab.view === route.view;

				return (
					<RouteLink
						key={tab.view}
						route={{ view: tab.view, id: '' }}
						navigate={navigate}
						className={current ? 'nav-tab nav-tab-active' : 'nav-tab'}
						current={current}
					>
						{tab.label}
					</RouteLink>
				);
			})}
		</nav>
	);
}
