/**
 * WordPress dependencies
 */
import { useCallback, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { Notice, Route } from './types';
import { EditScreen } from './edit-screen';
import { ImportExportScreen } from './import-export-screen';
import { ListScreen } from './list-screen';
import { Notices } from './notices';
import { useRoute } from './router';
import { SettingsScreen } from './settings-screen';
import { Tabs } from './tabs';

/**
 * The meta definition screen: the notices and the view of the current route, with tabs for the views that are not a
 * form.
 */
export function App() {
	const [route, move] = useRoute();
	const [notices, setNotices] = useState<Notice[]>([]);

	// The notices are at the top, out of view from the buttons at the bottom of a long screen, so the page goes there.
	const notify = useCallback((status: Notice['status'], message: string) => {
		setNotices([{ status, message }]);
		window.scrollTo(0, 0);
	}, []);

	// Moving to another view clears the notices, except the one that tells how the move came about.
	const navigate = useCallback(
		(next: Route, notice?: Notice) => {
			setNotices(notice ? [notice] : []);
			move(next);
		},
		[move]
	);

	const hasTabs = ['list', 'import-export', 'settings'].includes(route.view);

	return (
		<>
			<Notices
				notices={notices}
				onRemove={(index) => setNotices((current) => current.filter((_, position) => position !== index))}
			/>
			{hasTabs && (
				<>
					<h1>{__('Peroks Meta Fields and Columns', 'peroks-meta-fields-columns')}</h1>
					<Tabs route={route} navigate={navigate} />
				</>
			)}
			{'list' === route.view && <ListScreen navigate={navigate} notify={notify} />}
			{'import-export' === route.view && <ImportExportScreen notify={notify} />}
			{'settings' === route.view && <SettingsScreen notify={notify} />}
			{!hasTabs && (
				<EditScreen
					key={`${route.view}-${route.id}-${route.object}-${route.key}`}
					route={route}
					navigate={navigate}
					notify={notify}
				/>
			)}
		</>
	);
}
