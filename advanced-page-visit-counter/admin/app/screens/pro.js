import { Button, Notice, TextControl } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import {
	confirmAction,
	CopyField,
	Loaded,
	Panel,
	ProPanel,
} from '../components/ui';
import { formatDecimal, formatNumber } from '../utils/format';
import { settings } from '../utils/settings';
import { request, useApi } from '../utils/use-stats';

/**
 * A list of names, or a quiet line when empty.
 *
 * @param {Object}   props
 * @param {string}   props.title Heading.
 * @param {string[]} props.items Names.
 */
function NameList( { title, items } ) {
	return (
		<Panel title={ title }>
			{ items.length ? (
				<ul className="apvc-names">
					{ items.map( ( item, i ) => (
						<li key={ `${ item }-${ i }` }>{ item }</li>
					) ) }
				</ul>
			) : (
				<p className="apvc-card__empty">
					{ __(
						'Nothing right now.',
						'advanced-page-visit-counter'
					) }
				</p>
			) }
		</Panel>
	);
}

/**
 * Views per minute for the last 30 minutes, oldest on the left.
 *
 * @param {Object}   props
 * @param {number[]} props.minutes 30 counts.
 */
function MinuteBars( { minutes } ) {
	const max = Math.max( 1, ...minutes );
	return (
		<div
			className="apvc-minutes"
			role="img"
			aria-label={ sprintf(
				/* translators: %s: number of views. */
				__(
					'%s views in the last 30 minutes',
					'advanced-page-visit-counter'
				),
				formatNumber( minutes.reduce( ( a, b ) => a + b, 0 ) )
			) }
		>
			{ minutes.map( ( count, i ) => (
				<span
					key={ i }
					className="apvc-minutes__bar"
					style={ { height: `${ ( count / max ) * 100 }%` } }
					title={ String( count ) }
				/>
			) ) }
		</div>
	);
}

/**
 * Real-time: who is on the site now. Refreshes every 15 seconds while the
 * tab is visible.
 */
export function Realtime() {
	const state = useApi( settings.isPremium ? 'pro/realtime' : null );
	const { reload } = state;

	useEffect( () => {
		if ( ! settings.isPremium ) {
			return;
		}
		const timer = setInterval( () => {
			if ( ! document.hidden ) {
				reload();
			}
		}, 15000 );
		return () => clearInterval( timer );
	}, [ reload ] );

	if ( ! settings.isPremium ) {
		return (
			<ProPanel
				title={ __( 'Real-time', 'advanced-page-visit-counter' ) }
				intro={ __(
					'See who is on your site right now, updated every few seconds.',
					'advanced-page-visit-counter'
				) }
				features={ [
					__(
						'Visitors, views and pages in the last five minutes',
						'advanced-page-visit-counter'
					),
					__(
						'Views per minute for the last half hour',
						'advanced-page-visit-counter'
					),
					__(
						'Live pages, referrers, countries and campaigns',
						'advanced-page-visit-counter'
					),
				] }
			/>
		);
	}

	const data = state.data;
	const counts = data?.counts || {};
	const tiles = [
		[ 'visitors', __( 'Visitors', 'advanced-page-visit-counter' ) ],
		[ 'page_views', __( 'Views', 'advanced-page-visit-counter' ) ],
		[ 'pages', __( 'Pages', 'advanced-page-visit-counter' ) ],
		[ 'referrers', __( 'Referrers', 'advanced-page-visit-counter' ) ],
		[ 'countries', __( 'Countries', 'advanced-page-visit-counter' ) ],
		[ 'campaigns', __( 'Campaigns', 'advanced-page-visit-counter' ) ],
	];

	return (
		<main className="apvc-main">
			<Loaded state={ state }>
				{ data && (
					<>
						<p className="apvc-live">
							<span
								className="apvc-live__dot"
								aria-hidden="true"
							/>
							{ __(
								'Last five minutes · updates every 15 seconds',
								'advanced-page-visit-counter'
							) }
						</p>
						<div className="apvc-kpis">
							{ tiles.map( ( [ key, label ] ) => (
								<div className="apvc-card apvc-kpi" key={ key }>
									<span className="apvc-kpi__label">
										{ label }
									</span>
									<strong className="apvc-kpi__value">
										{ formatNumber( counts[ key ] ) }
									</strong>
								</div>
							) ) }
						</div>
						<Panel
							title={ __(
								'Views per minute',
								'advanced-page-visit-counter'
							) }
							description={ __(
								'Last 30 minutes',
								'advanced-page-visit-counter'
							) }
						>
							<MinuteBars minutes={ data.minutes } />
						</Panel>
						<div className="apvc-grid">
							<Panel
								title={ __(
									'Pages now',
									'advanced-page-visit-counter'
								) }
							>
								{ data.pages.length ? (
									<table className="apvc-table">
										<tbody>
											{ data.pages.map( ( page, i ) => (
												<tr
													key={ `${ page.title }-${ i }` }
												>
													<td>{ page.title }</td>
													<td className="is-num">
														{ formatNumber(
															page.views
														) }
													</td>
												</tr>
											) ) }
										</tbody>
									</table>
								) : (
									<p className="apvc-card__empty">
										{ __(
											'Nobody is reading right now.',
											'advanced-page-visit-counter'
										) }
									</p>
								) }
							</Panel>
							<NameList
								title={ __(
									'Referrers',
									'advanced-page-visit-counter'
								) }
								items={ data.referrers }
							/>
							<NameList
								title={ __(
									'Countries',
									'advanced-page-visit-counter'
								) }
								items={ data.countries }
							/>
							<NameList
								title={ __(
									'Campaigns',
									'advanced-page-visit-counter'
								) }
								items={ data.campaigns }
							/>
						</div>
					</>
				) }
			</Loaded>
		</main>
	);
}

const EMPTY_CAMPAIGN = {
	landing_page: '/',
	source: '',
	medium: '',
	campaign: '',
	term: '',
	content: '',
};

/**
 * Campaigns: build UTM links with a short URL, and see what they brought.
 */
export function Campaigns() {
	const state = useApi( settings.isPremium ? 'pro/campaigns' : null );
	const [ form, setForm ] = useState( EMPTY_CAMPAIGN );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const [ created, setCreated ] = useState( null );

	if ( ! settings.isPremium ) {
		return (
			<ProPanel
				title={ __( 'Campaigns', 'advanced-page-visit-counter' ) }
				intro={ __(
					'Build tracked links for newsletters, ads and social posts, and see which ones bring visitors.',
					'advanced-page-visit-counter'
				) }
				features={ [
					__(
						'UTM link builder with a short link on your own domain',
						'advanced-page-visit-counter'
					),
					__(
						'Visits, visitors and views per campaign',
						'advanced-page-visit-counter'
					),
					__(
						'Campaign column in CSV exports',
						'advanced-page-visit-counter'
					),
				] }
			/>
		);
	}

	const set = ( key ) => ( value ) =>
		setForm( ( prev ) => ( { ...prev, [ key ]: value } ) );
	const ready = form.source && form.medium && form.campaign;

	const create = () => {
		setBusy( true );
		setNotice( null );
		request( 'pro/campaigns', { method: 'POST', data: form } )
			.then( ( res ) => {
				setCreated( res );
				setForm( EMPTY_CAMPAIGN );
				state.reload();
			} )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( false ) );
	};

	const remove = ( row ) => {
		if (
			! confirmAction(
				sprintf(
					/* translators: %s: campaign name. */ __(
						'Delete the campaign “%s”? Its links stop being tracked as a campaign.',
						'advanced-page-visit-counter'
					),
					row.campaign
				)
			)
		) {
			return;
		}
		request( `pro/campaigns/${ row.id }`, { method: 'DELETE' } )
			.then( state.reload )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			);
	};

	const field = ( key, label, help, required ) => (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ required ? `${ label } *` : label }
			help={ help }
			value={ form[ key ] }
			onChange={ set( key ) }
			required={ required }
		/>
	);

	return (
		<main className="apvc-main">
			<div className="apvc-builder">
				<Panel
					title={ __(
						'New campaign',
						'advanced-page-visit-counter'
					) }
				>
					<div className="apvc-form">
						{ field(
							'landing_page',
							__( 'Landing page', 'advanced-page-visit-counter' ),
							sprintf(
								/* translators: %s: site address. */
								__(
									'A path on %s, such as /pricing/.',
									'advanced-page-visit-counter'
								),
								settings.homeUrl
							)
						) }
						<div className="apvc-form__grid">
							{ field(
								'source',
								__( 'Source', 'advanced-page-visit-counter' ),
								__(
									'Where the link is posted: newsletter, facebook.',
									'advanced-page-visit-counter'
								),
								true
							) }
							{ field(
								'medium',
								__( 'Medium', 'advanced-page-visit-counter' ),
								__(
									'The kind of link: email, social, cpc.',
									'advanced-page-visit-counter'
								),
								true
							) }
							{ field(
								'campaign',
								__(
									'Campaign name',
									'advanced-page-visit-counter'
								),
								__(
									'For example spring_sale.',
									'advanced-page-visit-counter'
								),
								true
							) }
							{ field(
								'term',
								__( 'Term', 'advanced-page-visit-counter' ),
								__(
									'Optional. Paid keywords.',
									'advanced-page-visit-counter'
								)
							) }
							{ field(
								'content',
								__( 'Content', 'advanced-page-visit-counter' ),
								__(
									'Optional. Tells two links in one post apart.',
									'advanced-page-visit-counter'
								)
							) }
						</div>
					</div>
					{ notice && (
						<Notice
							status={ notice.status }
							onRemove={ () => setNotice( null ) }
						>
							{ notice.text }
						</Notice>
					) }
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy || ! ready }
						onClick={ create }
					>
						{ __( 'Create links', 'advanced-page-visit-counter' ) }
					</Button>
				</Panel>
				{ created ? (
					<Panel
						title={ __(
							'Your links',
							'advanced-page-visit-counter'
						) }
					>
						<p className="apvc-help">
							{ __(
								'Short link',
								'advanced-page-visit-counter'
							) }
						</p>
						<CopyField
							value={ created.short_url }
							label={ __(
								'Short link',
								'advanced-page-visit-counter'
							) }
						/>
						<p className="apvc-help">
							{ __( 'Full link', 'advanced-page-visit-counter' ) }
						</p>
						<CopyField
							value={ created.url }
							label={ __(
								'Full link',
								'advanced-page-visit-counter'
							) }
						/>
					</Panel>
				) : (
					<Panel
						title={ __(
							'How it works',
							'advanced-page-visit-counter'
						) }
					>
						<p>
							{ __(
								'Each campaign gets a full link with UTM tags and a short link on your own domain. Share either one.',
								'advanced-page-visit-counter'
							) }
						</p>
						<p>
							{ __(
								'Visits that arrive through the link are counted for the campaign, here and on the Real-time screen.',
								'advanced-page-visit-counter'
							) }
						</p>
					</Panel>
				) }
			</div>
			<Panel title={ __( 'Campaigns', 'advanced-page-visit-counter' ) }>
				<Loaded state={ state }>
					{ state.data?.campaigns?.length ? (
						<table className="apvc-table apvc-table--auto">
							<thead>
								<tr>
									<th scope="col">
										{ __(
											'Campaign',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col">
										{ __(
											'Short link',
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
										{ __(
											'Views',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col" className="is-num">
										<span className="screen-reader-text">
											{ __(
												'Actions',
												'advanced-page-visit-counter'
											) }
										</span>
									</th>
								</tr>
							</thead>
							<tbody>
								{ state.data.campaigns.map( ( row ) => (
									<tr key={ row.id }>
										<td className="apvc-table__title">
											{ row.campaign }
											<span className="apvc-table__meta">
												{ [
													row.source,
													row.medium,
													row.landing_page,
												]
													.filter( Boolean )
													.join( ' · ' ) }
											</span>
										</td>
										<td>
											{ row.short_url && (
												<CopyField
													value={ row.short_url }
													label={ row.campaign }
												/>
											) }
										</td>
										<td className="is-num">
											{ formatNumber( row.visits ) }
										</td>
										<td className="is-num">
											{ formatNumber( row.views ) }
										</td>
										<td className="is-num">
											<Button
												variant="tertiary"
												size="compact"
												isDestructive
												onClick={ () => remove( row ) }
											>
												{ __(
													'Delete',
													'advanced-page-visit-counter'
												) }
											</Button>
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
					) : (
						<p className="apvc-card__empty">
							{ __(
								'No campaigns yet.',
								'advanced-page-visit-counter'
							) }
						</p>
					) }
				</Loaded>
			</Panel>
		</main>
	);
}

/**
 * WooCommerce: sales next to views for the selected range.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end }.
 */
export function WooCommerce( { range } ) {
	const state = useApi( settings.isPremium ? 'pro/woocommerce' : null, {
		start: range.start,
		end: range.end,
	} );

	if ( ! settings.isPremium ) {
		return (
			<ProPanel
				title={ __( 'WooCommerce', 'advanced-page-visit-counter' ) }
				intro={ __(
					'Put product views next to sales to see which products people look at but do not buy.',
					'advanced-page-visit-counter'
				) }
				features={ [
					__(
						'Gross and net sales, orders, refunds and coupons',
						'advanced-page-visit-counter'
					),
					__(
						'Best-selling and most-viewed products',
						'advanced-page-visit-counter'
					),
				] }
			/>
		);
	}

	const data = state.data;
	const money = ( value ) =>
		data ? `${ data.currency.symbol }${ formatDecimal( value ) }` : '';
	const tiles = data
		? [
				[
					__( 'Gross sales', 'advanced-page-visit-counter' ),
					money( data.totals.gross_sales ),
				],
				[
					__( 'Net sales', 'advanced-page-visit-counter' ),
					money( data.totals.net_sales ),
				],
				[
					__( 'Orders', 'advanced-page-visit-counter' ),
					formatNumber( data.totals.orders ),
				],
				[
					__( 'Products sold', 'advanced-page-visit-counter' ),
					formatNumber( data.totals.products_sold ),
				],
				[
					__( 'Refunds', 'advanced-page-visit-counter' ),
					money( data.totals.returns ),
				],
				[
					__( 'Coupon discounts', 'advanced-page-visit-counter' ),
					money( data.totals.coupons ),
				],
				[
					__( 'Cancelled orders', 'advanced-page-visit-counter' ),
					formatNumber( data.totals.cancelled_orders ),
				],
		  ]
		: [];

	const list = ( title, rows, column, value ) => (
		<Panel title={ title }>
			{ rows.length ? (
				<table className="apvc-table">
					<thead>
						<tr>
							<th scope="col">
								{ __(
									'Product',
									'advanced-page-visit-counter'
								) }
							</th>
							<th scope="col" className="is-num">
								{ column }
							</th>
						</tr>
					</thead>
					<tbody>
						{ rows.map( ( row, i ) => (
							<tr key={ `${ row.title }-${ i }` }>
								<td>
									{ row.url ? (
										<a
											href={ row.url }
											target="_blank"
											rel="noreferrer"
										>
											{ row.title }
										</a>
									) : (
										row.title
									) }
								</td>
								<td className="is-num">
									{ formatNumber( row[ value ] ) }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) : (
				<p className="apvc-card__empty">
					{ __(
						'No data in this period yet.',
						'advanced-page-visit-counter'
					) }
				</p>
			) }
		</Panel>
	);

	return (
		<main className="apvc-main">
			<Loaded state={ state }>
				{ data && (
					<>
						<div className="apvc-kpis">
							{ tiles.map( ( [ label, value ] ) => (
								<div
									className="apvc-card apvc-kpi"
									key={ label }
								>
									<span className="apvc-kpi__label">
										{ label }
									</span>
									<strong className="apvc-kpi__value">
										{ value }
									</strong>
								</div>
							) ) }
						</div>
						<div className="apvc-grid">
							{ list(
								__(
									'Best sellers',
									'advanced-page-visit-counter'
								),
								data.top,
								__( 'Sold', 'advanced-page-visit-counter' ),
								'qty'
							) }
							{ list(
								__(
									'Most viewed products',
									'advanced-page-visit-counter'
								),
								data.viewed,
								__( 'Views', 'advanced-page-visit-counter' ),
								'views'
							) }
						</div>
					</>
				) }
			</Loaded>
		</main>
	);
}
