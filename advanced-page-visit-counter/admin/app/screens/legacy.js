import { Button, Notice } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { confirmAction, Panel } from '../components/ui';
import { settings } from '../utils/settings';
import { request } from '../utils/use-stats';

/**
 * Shown once on sites updated from a version before 9.0: their old
 * statistics table cannot be read by this version.
 */
export default function Legacy() {
	const [ busy, setBusy ] = useState( '' );
	const [ error, setError ] = useState( '' );

	const run = ( action ) => {
		setBusy( action );
		setError( '' );
		request( 'tools/legacy', { method: 'POST', data: { action } } )
			.then( () => window.location.reload() )
			.catch( ( err ) => {
				setError( err.message );
				setBusy( '' );
			} );
	};

	return (
		<main className="apvc-main apvc-main--narrow">
			<Panel
				title={ __(
					'One step before you start',
					'advanced-page-visit-counter'
				) }
			>
				<p>
					{ __(
						'This site was using a version of Advanced Page Visit Counter older than 9.0. Statistics from that version are stored in a format this version cannot read, so counting starts again from zero.',
						'advanced-page-visit-counter'
					) }
				</p>
				<p>
					{ __(
						'Your settings are kept. Make a database backup first if you may want the old numbers later.',
						'advanced-page-visit-counter'
					) }
				</p>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }
				<div className="apvc-form__actions">
					<Button
						variant="primary"
						isBusy={ busy === 'fresh' }
						disabled={ !! busy }
						onClick={ () => run( 'fresh' ) }
					>
						{ __(
							'Start counting',
							'advanced-page-visit-counter'
						) }
					</Button>
					{ settings.legacy?.oldTables && (
						<Button
							variant="tertiary"
							isDestructive
							isBusy={ busy === 'clean' }
							disabled={ !! busy }
							onClick={ () => {
								if (
									confirmAction(
										__(
											'Delete the old statistics table? This cannot be undone.',
											'advanced-page-visit-counter'
										)
									)
								) {
									run( 'clean' );
								}
							} }
						>
							{ __(
								'Delete the old statistics',
								'advanced-page-visit-counter'
							) }
						</Button>
					) }
				</div>
			</Panel>
		</main>
	);
}
