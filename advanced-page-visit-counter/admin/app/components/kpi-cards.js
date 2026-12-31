import { __, sprintf } from '@wordpress/i18n';

import { change, formatDecimal, formatNumber } from '../utils/format';

const CARDS = [
	{
		key: 'views',
		label: __( 'Views', 'advanced-page-visit-counter' ),
		format: formatNumber,
	},
	{
		key: 'visitors',
		label: __( 'Visitors', 'advanced-page-visit-counter' ),
		format: formatNumber,
	},
	{
		key: 'new_visitors',
		label: __( 'New visitors', 'advanced-page-visit-counter' ),
		format: formatNumber,
	},
	{
		key: 'sessions',
		label: __( 'Visits', 'advanced-page-visit-counter' ),
		format: formatNumber,
	},
	{
		key: 'pages_per_session',
		label: __( 'Pages per visit', 'advanced-page-visit-counter' ),
		format: formatDecimal,
	},
];

/**
 * The totals row.
 *
 * @param {Object}      props
 * @param {Object|null} props.totals   This period.
 * @param {Object|null} props.previous Previous period, when comparing.
 * @param {boolean}     props.loading  Loading.
 */
export default function KpiCards( { totals, previous, loading } ) {
	return (
		<section
			className="apvc-kpis"
			aria-label={ __( 'Totals', 'advanced-page-visit-counter' ) }
			aria-busy={ loading }
		>
			{ CARDS.map( ( card ) => {
				const value = totals ? totals[ card.key ] : null;
				const diff =
					totals && previous
						? change( totals[ card.key ], previous[ card.key ] )
						: null;
				return (
					<div className="apvc-card apvc-kpi" key={ card.key }>
						<div className="apvc-kpi__label">{ card.label }</div>
						<div className="apvc-kpi__row">
							<div className="apvc-kpi__value">
								{ value === null ? '–' : card.format( value ) }
							</div>
							{ diff && (
								<div
									className={ `apvc-change is-${ diff.direction }` }
								>
									{ diff.text }
								</div>
							) }
						</div>
						{ previous && (
							<div className="apvc-kpi__prev">
								{ sprintf(
									/* translators: %s: value in the previous period. */
									__(
										'Previous period: %s',
										'advanced-page-visit-counter'
									),
									card.format( previous[ card.key ] )
								) }
							</div>
						) }
					</div>
				);
			} ) }
		</section>
	);
}
