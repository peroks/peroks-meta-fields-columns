/**
 * WordPress dependencies
 */
import { Notice as WpNotice } from '@wordpress/components';

/**
 * Internal dependencies
 */
import type { NoticesProps } from './types';

/**
 * The notices of the current screen. A message with several lines, as the server sends problems, is shown as a list.
 */
export function Notices(props: NoticesProps) {
	const { notices, onRemove } = props;

	return (
		<>
			{notices.map((notice, index) => {
				const lines = notice.message.split('\n');

				return (
					<WpNotice key={index} status={notice.status} onRemove={() => onRemove(index)}>
						{1 === lines.length ? (
							lines[0]
						) : (
							<ul className="peroks-meta-fields-columns-problems">
								{lines.map((line) => (
									<li key={line}>{line}</li>
								))}
							</ul>
						)}
					</WpNotice>
				);
			})}
		</>
	);
}
