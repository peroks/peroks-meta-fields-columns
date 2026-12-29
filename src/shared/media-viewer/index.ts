/**
 * Framework-agnostic media viewer for the classic admin controls. It only displays what it is given: a normalized
 * media (see ../media-basic.ts), it resolves nothing.
 */

/**
 * Internal dependencies
 */
import type { BasicMedia } from '../media-basic';
import './index.css';

export type MediaViewer = {
	/**
	 * Displays the media, or clears the viewer without one. Unchanged media is left alone, so a video isn't reloaded.
	 */
	setMedia: (media?: Pick<BasicMedia, 'alt' | 'type' | 'url'>) => void;
};

/**
 * Creates a viewer in the container: an image, a muted video, or a file icon for anything else.
 * A media of unknown type is displayed as an image.
 */
export function createMediaViewer(container: HTMLElement): MediaViewer {
	let current = '';
	container.classList.add('peroks-meta-fields-columns-media-viewer');

	const setMedia: MediaViewer['setMedia'] = (media) => {
		const url = media?.url ?? '';
		const type = media?.type ?? 'image';
		const key = `${type} ${url}`;

		if (key === current) {
			return;
		}

		current = key;
		container.replaceChildren();

		if (!url) {
			return;
		}

		if (type === 'image') {
			const image = document.createElement('img');
			image.src = url;
			image.alt = media?.alt ?? '';
			container.append(image);
		} else if (type === 'video') {
			const video = document.createElement('video');
			video.src = url;
			video.preload = 'metadata';
			video.muted = true;
			container.append(video);
		} else {
			const icon = document.createElement('span');
			icon.className = 'dashicons dashicons-media-default';
			icon.setAttribute('aria-hidden', 'true');

			const file = document.createElement('div');
			file.className = 'peroks-meta-fields-columns-media-viewer__file';
			file.append(icon);
			container.append(file);
		}
	};

	return { setMedia };
}
