import { Notice } from '@wordpress/components';
import { createInterpolateElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import { BreakdownCard, DevicesCard, TopPages } from './components/cards';
import { SourcesCard } from './components/insights';
import KpiCards from './components/kpi-cards';
import ViewsChart from './components/views-chart';
import { settings } from './utils/settings';
import useStats from './utils/use-stats';

/**
 * The Dashboard screen.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end, compare }.
 */
export default function Dashboard( { range } ) {
	const base = { start: range.start, end: range.end };
	const overview = useStats( 'overview', {
		...base,
		compare: range.compare,
	} );
	const pages = useStats( 'top-pages', {
		...base,
		compare: range.compare,
		limit: 10,
	} );
	const sources = useStats( 'sources', {
		...base,
		compare: range.compare,
	} );
	const countries = useStats( 'breakdown', {
		...base,
		compare: range.compare,
		dimension: 'country',
	} );
	const devices = useStats( 'breakdown', { ...base, dimension: 'device' } );
	const browsers = useStats( 'breakdown', { ...base, dimension: 'browser' } );

	const data = overview.data;
	const previous = range.compare ? data?.previous : null;

	return (
		<main className="apvc-main">
			{ settings.geoMissing && (
				<Notice status="warning" isDismissible={ false }>
					{ createInterpolateElement(
						__(
							'The location database is still downloading, so new visits have no country yet and are not counted here. If this lasts more than 10 minutes, update it in <a>Settings</a>.',
							'advanced-page-visit-counter'
						),
						// eslint-disable-next-line jsx-a11y/anchor-has-content
						{ a: <a href={ settings.settingsUrl } /> }
					) }
				</Notice>
			) }
			{ overview.error && (
				<Notice status="error" isDismissible={ false }>
					{ overview.error }
				</Notice>
			) }
			<KpiCards
				totals={ data?.totals || null }
				previous={ previous?.totals || null }
				loading={ overview.loading }
			/>
			<ViewsChart
				daily={ data?.daily || null }
				previous={ previous?.daily || null }
			/>
			<div className="apvc-grid">
				<TopPages state={ pages } compare={ range.compare } />
				<SourcesCard
					state={ sources }
					compare={ range.compare }
					action={ {
						label: __(
							'All sources',
							'advanced-page-visit-counter'
						),
						url: addQueryArgs( settings.reportsUrl, {
							tab: 'sources',
						} ),
					} }
				/>
			</div>
			<div className="apvc-grid">
				<BreakdownCard
					title={ __( 'Countries', 'advanced-page-visit-counter' ) }
					column={ __( 'Country', 'advanced-page-visit-counter' ) }
					state={ countries }
					compare={ range.compare }
				/>
				<DevicesCard devices={ devices } browsers={ browsers } />
			</div>
		</main>
	);
}
