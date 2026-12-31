import { useEffect, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	CategoryScale,
	Chart,
	Filler,
	LinearScale,
	LineController,
	LineElement,
	PointElement,
	Tooltip,
} from 'chart.js';

import { dayLabel } from '../utils/dates';
import { formatNumber } from '../utils/format';
import { settings } from '../utils/settings';

Chart.register(
	CategoryScale,
	LinearScale,
	LineController,
	LineElement,
	PointElement,
	Filler,
	Tooltip
);

const BLUE = '#2271b1';
const GREY = '#8c8f94';

/**
 * Daily views, with the previous period as a dashed line.
 *
 * @param {Object}      props
 * @param {Object|null} props.daily    { dates, views }.
 * @param {Object|null} props.previous Previous period's daily data.
 */
export default function ViewsChart( { daily, previous } ) {
	const canvas = useRef( null );
	const chart = useRef( null );

	useEffect( () => {
		if ( ! canvas.current || ! daily ) {
			return;
		}
		const reduceMotion = window.matchMedia(
			'(prefers-reduced-motion: reduce)'
		).matches;
		const datasets = [
			{
				label: __( 'This period', 'advanced-page-visit-counter' ),
				data: daily.views,
				borderColor: BLUE,
				backgroundColor: 'rgba(34, 113, 177, 0.08)',
				fill: true,
				borderWidth: 2.5,
				tension: 0.3,
				pointRadius: daily.views.length > 45 ? 0 : 2,
				pointHoverRadius: 4,
			},
		];
		if ( previous ) {
			datasets.push( {
				label: __( 'Previous period', 'advanced-page-visit-counter' ),
				data: previous.views,
				borderColor: GREY,
				borderDash: [ 6, 5 ],
				borderWidth: 2,
				tension: 0.3,
				pointRadius: 0,
				pointHoverRadius: 3,
				fill: false,
			} );
		}

		chart.current?.destroy();
		chart.current = new Chart( canvas.current, {
			type: 'line',
			data: { labels: daily.dates.map( dayLabel ), datasets },
			options: {
				responsive: true,
				maintainAspectRatio: false,
				animation: reduceMotion ? false : { duration: 300 },
				interaction: { mode: 'index', intersect: false },
				locale: settings.locale,
				scales: {
					x: {
						grid: { display: false },
						ticks: {
							maxTicksLimit: 8,
							maxRotation: 0,
							color: '#646970',
						},
					},
					y: {
						beginAtZero: true,
						grid: { color: '#f0f0f1' },
						border: { display: false },
						ticks: {
							precision: 0,
							color: '#646970',
							callback: ( value ) => formatNumber( value ),
						},
					},
				},
				plugins: {
					tooltip: {
						callbacks: {
							title: ( items ) =>
								items.length
									? dayLabel(
											daily.dates[ items[ 0 ].dataIndex ]
									  )
									: '',
							label: ( item ) => {
								const day =
									item.datasetIndex === 1 && previous
										? ` (${ dayLabel(
												previous.dates[ item.dataIndex ]
										  ) })`
										: '';
								return `${
									item.dataset.label
								}${ day }: ${ formatNumber( item.parsed.y ) }`;
							},
						},
					},
				},
			},
		} );
	}, [ daily, previous ] );

	useEffect( () => () => chart.current?.destroy(), [] );

	const total = daily ? daily.views.reduce( ( a, b ) => a + b, 0 ) : 0;

	return (
		<section className="apvc-card apvc-chart">
			<div className="apvc-card__head">
				<h2>
					{ __( 'Views per day', 'advanced-page-visit-counter' ) }
				</h2>
				<div className="apvc-legend">
					<span className="apvc-legend__item">
						<span className="apvc-legend__line" />
						{ __( 'This period', 'advanced-page-visit-counter' ) }
					</span>
					{ previous && (
						<span className="apvc-legend__item">
							<span className="apvc-legend__line is-dashed" />
							{ __(
								'Previous period',
								'advanced-page-visit-counter'
							) }
						</span>
					) }
				</div>
			</div>
			<div className="apvc-chart__canvas">
				<canvas
					ref={ canvas }
					role="img"
					aria-label={ __(
						'Line chart of views per day',
						'advanced-page-visit-counter'
					) }
				/>
				{ daily && total === 0 && (
					<p className="apvc-chart__empty">
						{ __(
							'No views in this period yet.',
							'advanced-page-visit-counter'
						) }
					</p>
				) }
			</div>
		</section>
	);
}
