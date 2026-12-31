import { Notice, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { change, formatNumber, formatShare } from '../utils/format';
import { settings } from '../utils/settings';

/**
 * Card frame with a heading, loading and error states.
 *
 * @param {Object}  props
 * @param {string}  props.title    Heading.
 * @param {Object}  props.action   Optional { label, url } link in the head.
 * @param {Object}  props.state    useStats() state.
 * @param {boolean} props.isEmpty  Whether there is nothing to show.
 * @param {Object}  props.children Body.
 */
export function Card( { title, action, state, isEmpty, children } ) {
	let body = children;
	if ( state.error ) {
		body = (
			<Notice status="error" isDismissible={ false }>
				{ state.error }
			</Notice>
		);
	} else if ( ! state.data ) {
		body = (
			<div className="apvc-card__loading">
				<Spinner />
			</div>
		);
	} else if ( isEmpty ) {
		body = (
			<p className="apvc-card__empty">
				{ __(
					'No data in this period yet.',
					'advanced-page-visit-counter'
				) }
			</p>
		);
	}
	return (
		<section className="apvc-card" aria-busy={ state.loading }>
			<div className="apvc-card__head">
				<h2>{ title }</h2>
				{ action && <a href={ action.url }>{ action.label }</a> }
			</div>
			{ body }
		</section>
	);
}

/**
 * A table cell with the change against the previous period.
 *
 * @param {Object} props
 * @param {number} props.now    This period.
 * @param {number} props.before Previous period.
 */
export function ChangeCell( { now, before } ) {
	const diff = change( now, before ?? 0 );
	return (
		<td
			className={ `is-num apvc-change is-${ diff?.direction || 'flat' }` }
		>
			{ diff ? diff.text : '–' }
		</td>
	);
}

/**
 * Most viewed pages.
 *
 * @param {Object}  props
 * @param {Object}  props.state   useStats() state for top-pages.
 * @param {boolean} props.compare Show the change column.
 */
export function TopPages( { state, compare } ) {
	const pages = state.data?.pages || [];
	return (
		<Card
			title={ __( 'Top pages', 'advanced-page-visit-counter' ) }
			action={ {
				label: __( 'All pages', 'advanced-page-visit-counter' ),
				url: settings.reportsUrl,
			} }
			state={ state }
			isEmpty={ ! pages.length }
		>
			<table className="apvc-table">
				<thead>
					<tr>
						<th scope="col">
							{ __( 'Page', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ __( 'Views', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ __( 'Visits', 'advanced-page-visit-counter' ) }
						</th>
						{ compare && (
							<th scope="col" className="is-num">
								{ __(
									'Change',
									'advanced-page-visit-counter'
								) }
							</th>
						) }
					</tr>
				</thead>
				<tbody>
					{ pages.map( ( page ) => {
						const diff = compare
							? change( page.views, page.previous_views ?? 0 )
							: null;
						return (
							<tr key={ page.id }>
								<td className="apvc-table__title">
									{ page.url ? (
										<a
											href={ page.url }
											target="_blank"
											rel="noreferrer"
										>
											{ page.title }
										</a>
									) : (
										page.title
									) }
									{ page.type && (
										<span className="apvc-table__meta">
											{ page.type }
										</span>
									) }
								</td>
								<td className="is-num">
									{ formatNumber( page.views ) }
								</td>
								<td className="is-num">
									{ formatNumber( page.sessions ) }
								</td>
								{ compare && (
									<td
										className={ `is-num apvc-change is-${
											diff?.direction || 'flat'
										}` }
									>
										{ diff ? diff.text : '–' }
									</td>
								) }
							</tr>
						);
					} ) }
				</tbody>
			</table>
		</Card>
	);
}

/**
 * A list with a share bar per row (traffic sources, countries, browsers…).
 *
 * @param {Object}  props
 * @param {string}  props.title   Heading.
 * @param {Object}  props.state   useStats() state for breakdown.
 * @param {string}  props.column  Label for the first column.
 * @param {Object}  props.action  Optional head link.
 * @param {boolean} props.compare Show the change against the previous period.
 */
export function BreakdownCard( { title, state, column, action, compare } ) {
	const rows = state.data?.rows || [];
	const total = rows.reduce( ( sum, row ) => sum + row.visits, 0 );
	const max = rows.reduce( ( top, row ) => Math.max( top, row.visits ), 0 );
	return (
		<Card
			title={ title }
			state={ state }
			isEmpty={ ! rows.length }
			action={ action }
		>
			<table className="apvc-table apvc-table--bars">
				<thead>
					<tr>
						<th scope="col">{ column }</th>
						<th scope="col" className="is-num">
							{ __( 'Visits', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ __( 'Share', 'advanced-page-visit-counter' ) }
						</th>
						{ compare && (
							<th scope="col" className="is-num">
								{ __(
									'Change',
									'advanced-page-visit-counter'
								) }
							</th>
						) }
					</tr>
				</thead>
				<tbody>
					{ rows.map( ( row ) => (
						<tr
							key={
								row.code
									? `${ row.label }|${ row.code }`
									: row.label
							}
						>
							<td>
								<div className="apvc-bar">
									<span>{ row.label }</span>
									<span
										className="apvc-bar__fill"
										style={ {
											width: `${
												max
													? ( row.visits / max ) * 100
													: 0
											}%`,
										} }
									/>
								</div>
							</td>
							<td className="is-num">
								{ formatNumber( row.visits ) }
							</td>
							<td className="is-num">
								{ formatShare(
									total ? row.visits / total : 0
								) }
							</td>
							{ compare && (
								<ChangeCell
									now={ row.visits }
									before={ row.previous_visits }
								/>
							) }
						</tr>
					) ) }
				</tbody>
			</table>
		</Card>
	);
}

/**
 * Device split as one stacked bar, then the top browsers.
 *
 * @param {Object} props
 * @param {Object} props.devices  useStats() state for device.
 * @param {Object} props.browsers useStats() state for browser.
 */
export function DevicesCard( { devices, browsers } ) {
	const rows = devices.data?.rows || [];
	const total = rows.reduce( ( sum, row ) => sum + row.visits, 0 );
	const top = ( browsers.data?.rows || [] ).slice( 0, 5 );
	const browserTotal = ( browsers.data?.rows || [] ).reduce(
		( sum, row ) => sum + row.visits,
		0
	);
	return (
		<Card
			title={ __( 'Devices', 'advanced-page-visit-counter' ) }
			state={ devices }
			isEmpty={ ! rows.length }
		>
			<div className="apvc-split" aria-hidden="true">
				{ rows.map( ( row, i ) => (
					<span
						key={ row.label }
						className={ `apvc-split__part is-${ i % 4 }` }
						style={ {
							width: `${
								total ? ( row.visits / total ) * 100 : 0
							}%`,
						} }
					/>
				) ) }
			</div>
			<ul className="apvc-split__legend">
				{ rows.map( ( row, i ) => (
					<li key={ row.label }>
						<span className={ `apvc-split__dot is-${ i % 4 }` } />
						<span className="apvc-split__name">{ row.label }</span>
						<strong>
							{ formatShare( total ? row.visits / total : 0 ) }
						</strong>
					</li>
				) ) }
			</ul>
			{ top.length > 0 && (
				<table className="apvc-table">
					<thead>
						<tr>
							<th scope="col">
								{ __(
									'Browser',
									'advanced-page-visit-counter'
								) }
							</th>
							<th scope="col" className="is-num">
								{ __( 'Share', 'advanced-page-visit-counter' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ top.map( ( row ) => (
							<tr key={ row.label }>
								<td>{ row.label }</td>
								<td className="is-num">
									{ formatShare(
										browserTotal
											? row.visits / browserTotal
											: 0
									) }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }
		</Card>
	);
}
