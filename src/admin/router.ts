/**
 * WordPress dependencies
 */
import { useCallback, useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import type { ObjectType, Route, View } from './types';

const PAGE = 'peroks-meta-fields-columns';
const VIEWS: string[] = ['new', 'edit', 'import-export', 'settings'];

/** Asks whether the current view may be left, set by a view with unsaved changes. */
let leaveGuard: (() => boolean) | null = null;

/** Sets or clears the guard that the browser's Back and Forward buttons ask before another view replaces this one. */
export function setLeaveGuard(guard: (() => boolean) | null): void {
	leaveGuard = guard;
}

/**
 * Reads the route from the URL: `?view=new`, `?view=new&definition=<id>` (a copy of that one),
 * `?view=new&object=<type>&key=<key>` (a registered meta key), `?view=edit&definition=<id>`,
 * `?view=import-export` or `?view=settings`, the list otherwise.
 */
export function parseRoute(): Route {
	const params = new URLSearchParams(window.location.search);
	const view = params.get('view');

	const object = params.get('object');

	return {
		view: view && VIEWS.includes(view) ? (view as View) : 'list',
		id: params.get('definition') ?? '',
		object: 'post' === object || 'term' === object || 'user' === object ? (object as ObjectType) : undefined,
		key: params.get('key') ?? '',
	};
}

/** Builds the admin URL of a route. */
export function routeUrl(route: Route): string {
	const params = new URLSearchParams({ page: PAGE });

	if ('list' !== route.view) {
		params.set('view', route.view);
	}

	if (route.id) {
		params.set('definition', route.id);
	}

	if (route.object && route.key) {
		params.set('object', route.object);
		params.set('key', route.key);
	}

	return `${window.location.pathname}?${params.toString()}`;
}

/** The current route, and a function that moves to another one without reloading, so Back and reload keep working. */
export function useRoute(): [Route, (route: Route) => void] {
	const [route, setRoute] = useState<Route>(parseRoute);

	useEffect(() => {
		const onPopState = () => {
			if (leaveGuard && !leaveGuard()) {
				// Back and Forward have already changed the URL: put the one of this view back.
				window.history.pushState(null, '', routeUrl(route));
				return;
			}

			setRoute(parseRoute());
		};

		window.addEventListener('popstate', onPopState);
		return () => window.removeEventListener('popstate', onPopState);
	}, [route]);

	const navigate = useCallback((next: Route) => {
		window.history.pushState(null, '', routeUrl(next));
		setRoute(next);
		window.scrollTo(0, 0);
	}, []);

	return [route, navigate];
}
