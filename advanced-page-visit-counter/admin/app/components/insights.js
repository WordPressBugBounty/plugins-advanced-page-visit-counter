import { __, _n, sprintf } from '@wordpress/i18n';

import { formatNumber, formatShare } from '../utils/format';
import useStats from '../utils/use-stats';
import { BreakdownCard, Card, ChangeCell } from './cards';

/**
 * Visits per traffic-source group, as a breakdown card.
 *
 * @param {Object}  props
 * @param {Object}  props.state   useStats() state for sources.
 * @param {boolean} props.compare Show the change column.
 * @param {Object}  props.action  Optional head link.
 */
export function SourcesCard( { state, compare, action } ) {
	const rows = ( state.data?.groups || [] ).filter(
		( group ) => group.visits || group.previous_visits
	);
	return (
		<BreakdownCard
			title={ __( 'Traffic sources', 'advanced-page-visit-counter' ) }
			column={ __( 'Source', 'advanced-page-visit-counter' ) }
			state={ { ...state, data: state.data ? { rows } : null } }
			compare={ compare }
			action={ action }
		/>
	);
}

/**
 * Sources tab: the groups, then every site and campaign behind them.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end, compare }.
 */
export function SourcesTab( { range } ) {
	const state = useStats( 'sources', {
		start: range.start,
		end: range.end,
		compare: range.compare,
	} );
	const groups = state.data?.groups || [];
	const labels = Object.fromEntries(
		groups.map( ( group ) => [ group.key, group.label ] )
	);
	const sites = state.data?.sites || [];
	const total = groups.reduce( ( sum, group ) => sum + group.visits, 0 );

	return (
		<div className="apvc-grid">
			<SourcesCard state={ state } compare={ range.compare } />
			<Card
				title={ __(
					'Sites and campaigns',
					'advanced-page-visit-counter'
				) }
				state={ state }
				isEmpty={ ! sites.length }
			>
				<table className="apvc-table">
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Site', 'advanced-page-visit-counter' ) }
							</th>
							<th scope="col">
								{ __(
									'Source',
									'advanced-page-visit-counter'
								) }
							</th>
							<th scope="col" className="is-num">
								{ __(
									'Visits',
									'advanced-page-visit-counter'
								) }
							</th>
							<th scope="col" className="is-num">
								{ __( 'Share', 'advanced-page-visit-counter' ) }
							</th>
							{ range.compare && (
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
						{ sites.map( ( site ) => (
							<tr key={ `${ site.group }|${ site.label }` }>
								<td>{ site.label }</td>
								<td>{ labels[ site.group ] || site.group }</td>
								<td className="is-num">
									{ formatNumber( site.visits ) }
								</td>
								<td className="is-num">
									{ formatShare(
										total ? site.visits / total : 0
									) }
								</td>
								{ range.compare && (
									<ChangeCell
										now={ site.visits }
										before={ site.previous_visits }
									/>
								) }
							</tr>
						) ) }
					</tbody>
				</table>
			</Card>
		</div>
	);
}

/**
 * Page title, linked to the page when it has a URL.
 *
 * @param {Object} props
 * @param {Object} props.row { title, url, type }.
 */
function PageTitle( { row } ) {
	return (
		<td className="apvc-table__title">
			{ row.url ? (
				<a href={ row.url } target="_blank" rel="noreferrer">
					{ row.title }
				</a>
			) : (
				row.title
			) }
			{ row.type && (
				<span className="apvc-table__meta">{ row.type }</span>
			) }
		</td>
	);
}

/**
 * Entry or exit pages.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end, compare }.
 * @param {string} props.which entry or exit.
 */
function EntryExitCard( { range, which } ) {
	const state = useStats( 'entry-exit', {
		start: range.start,
		end: range.end,
		compare: range.compare,
		which,
		limit: 25,
	} );
	const rows = state.data?.rows || [];
	const isEntry = which === 'entry';

	return (
		<Card
			title={
				isEntry
					? __( 'Entry pages', 'advanced-page-visit-counter' )
					: __( 'Exit pages', 'advanced-page-visit-counter' )
			}
			state={ state }
			isEmpty={ ! rows.length }
		>
			<p className="apvc-card__intro">
				{ isEntry
					? __(
							'The first page of each visit. A bounce is a visit that saw only that page.',
							'advanced-page-visit-counter'
					  )
					: __(
							'The last page of each visit. Exit rate is the share of the page’s views that ended a visit.',
							'advanced-page-visit-counter'
					  ) }
			</p>
			<table className="apvc-table">
				<thead>
					<tr>
						<th scope="col">
							{ __( 'Page', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ isEntry
								? __( 'Entries', 'advanced-page-visit-counter' )
								: __( 'Exits', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ isEntry
								? __(
										'Bounce rate',
										'advanced-page-visit-counter'
								  )
								: __(
										'Exit rate',
										'advanced-page-visit-counter'
								  ) }
						</th>
						{ range.compare && (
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
					{ rows.map( ( row ) => {
						const rate = isEntry
							? row.bounces / row.visits
							: row.visits / row.views;
						return (
							<tr key={ row.id }>
								<PageTitle row={ row } />
								<td className="is-num">
									{ formatNumber( row.visits ) }
								</td>
								<td className="is-num">
									{ formatShare( rate || 0 ) }
								</td>
								{ range.compare && (
									<ChangeCell
										now={ row.visits }
										before={ row.previous_visits }
									/>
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
 * Entry and exit tab.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end, compare }.
 */
export function EntryExitTab( { range } ) {
	return (
		<div className="apvc-grid">
			<EntryExitCard range={ range } which="entry" />
			<EntryExitCard range={ range } which="exit" />
		</div>
	);
}

/**
 * Views per author, category or tag, each with its top posts.
 *
 * @param {Object}  props
 * @param {string}  props.title   Heading.
 * @param {string}  props.column  First column label.
 * @param {Object}  props.state   useStats() state.
 * @param {boolean} props.compare Show the change column.
 */
function GroupCard( { title, column, state, compare } ) {
	const rows = state.data?.rows || [];
	return (
		<Card title={ title } state={ state } isEmpty={ ! rows.length }>
			<table className="apvc-table apvc-table--groups">
				<thead>
					<tr>
						<th scope="col">{ column }</th>
						<th scope="col" className="is-num">
							{ __( 'Views', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col" className="is-num">
							{ __( 'Posts', 'advanced-page-visit-counter' ) }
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
						<tr key={ row.id }>
							<td className="apvc-table__title">
								<details className="apvc-details">
									<summary>{ row.label }</summary>
									<ol className="apvc-details__list">
										{ row.top.map( ( post ) => (
											<li key={ post.post_id }>
												{ post.url ? (
													<a
														href={ post.url }
														target="_blank"
														rel="noreferrer"
													>
														{ post.title }
													</a>
												) : (
													post.title
												) }
												<span className="apvc-table__meta">
													{ sprintf(
														/* translators: %s: number of views. */
														_n(
															'%s view',
															'%s views',
															post.views,
															'advanced-page-visit-counter'
														),
														formatNumber(
															post.views
														)
													) }
												</span>
											</li>
										) ) }
									</ol>
								</details>
							</td>
							<td className="is-num">
								{ formatNumber( row.views ) }
							</td>
							<td className="is-num">
								{ formatNumber( row.posts ) }
							</td>
							{ compare && (
								<ChangeCell
									now={ row.views }
									before={ row.previous_views }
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
 * Authors and topics tab.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end, compare }.
 */
export function AuthorsTab( { range } ) {
	const base = {
		start: range.start,
		end: range.end,
		compare: range.compare,
		limit: 25,
	};
	const authors = useStats( 'authors', base );
	const categories = useStats( 'terms', { ...base, taxonomy: 'category' } );
	const tags = useStats( 'terms', { ...base, taxonomy: 'post_tag' } );

	return (
		<>
			<p className="apvc-help">
				{ __(
					'Open a row to see its three most viewed posts. A post in two categories counts towards both.',
					'advanced-page-visit-counter'
				) }
			</p>
			<div className="apvc-grid apvc-grid--three">
				<GroupCard
					title={ __( 'Authors', 'advanced-page-visit-counter' ) }
					column={ __( 'Author', 'advanced-page-visit-counter' ) }
					state={ authors }
					compare={ range.compare }
				/>
				<GroupCard
					title={ __( 'Categories', 'advanced-page-visit-counter' ) }
					column={ __( 'Category', 'advanced-page-visit-counter' ) }
					state={ categories }
					compare={ range.compare }
				/>
				<GroupCard
					title={ __( 'Tags', 'advanced-page-visit-counter' ) }
					column={ __( 'Tag', 'advanced-page-visit-counter' ) }
					state={ tags }
					compare={ range.compare }
				/>
			</div>
		</>
	);
}
