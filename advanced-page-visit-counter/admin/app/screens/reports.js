import {
	Button,
	CheckboxControl,
	Modal,
	Notice,
	SelectControl,
	TabPanel,
	TextControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

import { BreakdownCard, ChangeCell, DevicesCard } from '../components/cards';
import { AuthorsTab, EntryExitTab, SourcesTab } from '../components/insights';
import { Loaded, Pagination, Panel, useUrlParam } from '../components/ui';
import { formatNumber } from '../utils/format';
import { settings } from '../utils/settings';
import useStats, { request, useApi } from '../utils/use-stats';

const PER_PAGE = 20;

/**
 * Change the number a page's counter starts from.
 *
 * @param {Object}   props
 * @param {Object}   props.page    Page row.
 * @param {Function} props.onClose Called after closing; true when saved.
 */
function StartingCountModal( { page, onClose } ) {
	const [ count, setCount ] = useState( String( page.starting_count || 0 ) );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );

	const save = () => {
		setBusy( true );
		request( `pages/${ page.post_id }/starting-count`, {
			method: 'POST',
			data: { count: parseInt( count, 10 ) || 0 },
		} )
			.then( () => onClose( true ) )
			.catch( ( err ) => {
				setError( err.message );
				setBusy( false );
			} );
	};

	return (
		<Modal
			title={ __( 'Starting count', 'advanced-page-visit-counter' ) }
			onRequestClose={ () => onClose( false ) }
			size="small"
		>
			<p>
				{ sprintf(
					/* translators: %s: page title. */
					__(
						'The counter for “%s” adds this number to the views recorded by the plugin. Use it to carry over views from before the plugin was installed.',
						'advanced-page-visit-counter'
					),
					page.title
				) }
			</p>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				type="number"
				min={ 0 }
				label={ __( 'Start from', 'advanced-page-visit-counter' ) }
				value={ count }
				onChange={ setCount }
			/>
			<div className="apvc-modal__actions">
				<Button variant="tertiary" onClick={ () => onClose( false ) }>
					{ __( 'Cancel', 'advanced-page-visit-counter' ) }
				</Button>
				<Button
					variant="primary"
					isBusy={ busy }
					disabled={ busy }
					onClick={ save }
				>
					{ __( 'Save', 'advanced-page-visit-counter' ) }
				</Button>
			</div>
		</Modal>
	);
}

/**
 * All pages viewed in the range.
 *
 * @param {Object}   props
 * @param {Object}   props.range  { start, end }.
 * @param {Function} props.onOpen Called with a page id to see its views.
 */
function PagesTab( { range, onOpen } ) {
	const [ search, setSearch ] = useState( '' );
	const [ postType, setPostType ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ editing, setEditing ] = useState( null );
	const filters = useStats( 'filters', {} );
	const state = useStats( 'pages', {
		start: range.start,
		end: range.end,
		compare: range.compare,
		search,
		post_type: postType,
		page,
		per_page: PER_PAGE,
	} );
	const rows = state.data?.rows || [];

	return (
		<Panel
			title={ __( 'Pages', 'advanced-page-visit-counter' ) }
			actions={
				<div className="apvc-filters">
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Type', 'advanced-page-visit-counter' ) }
						hideLabelFromVision
						value={ postType }
						options={ [
							{
								value: '',
								label: __(
									'All types',
									'advanced-page-visit-counter'
								),
							},
							...( filters.data?.post_types || [] ),
						] }
						onChange={ ( value ) => {
							setPostType( value );
							setPage( 1 );
						} }
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="search"
						label={ __(
							'Search titles',
							'advanced-page-visit-counter'
						) }
						hideLabelFromVision
						placeholder={ __(
							'Search titles',
							'advanced-page-visit-counter'
						) }
						value={ search }
						onChange={ ( value ) => {
							setSearch( value );
							setPage( 1 );
						} }
					/>
				</div>
			}
		>
			<Loaded state={ state }>
				{ rows.length ? (
					<>
						<table className="apvc-table">
							<thead>
								<tr>
									<th scope="col">
										{ __(
											'Page',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col" className="is-num">
										{ __(
											'Views',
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
									<th scope="col" className="is-num">
										{ __(
											'Visitors',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col" className="is-num">
										{ __(
											'All time',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col" className="is-num">
										{ __(
											'Starts from',
											'advanced-page-visit-counter'
										) }
									</th>
								</tr>
							</thead>
							<tbody>
								{ rows.map( ( row ) => (
									<tr key={ row.id }>
										<td className="apvc-table__title">
											<Button
												variant="link"
												onClick={ () =>
													onOpen( row.id )
												}
											>
												{ row.title }
											</Button>
											<span className="apvc-table__meta">
												{ row.type }
												{ row.url && (
													<>
														{ ' · ' }
														<a
															href={ row.url }
															target="_blank"
															rel="noreferrer"
														>
															{ __(
																'View page',
																'advanced-page-visit-counter'
															) }
														</a>
													</>
												) }
											</span>
										</td>
										<td className="is-num">
											{ formatNumber( row.views ) }
										</td>
										{ range.compare && (
											<ChangeCell
												now={ row.views }
												before={ row.previous_views }
											/>
										) }
										<td className="is-num">
											{ formatNumber( row.visitors ) }
										</td>
										<td className="is-num">
											{ formatNumber( row.all_time ) }
										</td>
										<td className="is-num">
											{ row.can_edit ? (
												<Button
													variant="link"
													onClick={ () =>
														setEditing( row )
													}
													aria-label={ sprintf(
														/* translators: %s: page title. */
														__(
															'Change the starting count of %s',
															'advanced-page-visit-counter'
														),
														row.title
													) }
												>
													{ formatNumber(
														row.starting_count
													) }
												</Button>
											) : (
												formatNumber(
													row.starting_count
												)
											) }
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
						<Pagination
							page={ page }
							perPage={ PER_PAGE }
							total={ state.data.total }
							onChange={ setPage }
						/>
					</>
				) : (
					<p className="apvc-card__empty">
						{ __(
							'No pages were viewed in this period.',
							'advanced-page-visit-counter'
						) }
					</p>
				) }
			</Loaded>
			{ editing && (
				<StartingCountModal
					page={ editing }
					onClose={ ( saved ) => {
						setEditing( null );
						if ( saved ) {
							state.reload();
						}
					} }
				/>
			) }
		</Panel>
	);
}

/**
 * Every view of one page, with device and location filters.
 *
 * @param {Object}   props
 * @param {number}   props.id     views_data id.
 * @param {Object}   props.range  { start, end }.
 * @param {Function} props.onBack Back to the list.
 */
function PageViews( { id, range, onBack } ) {
	const [ filter, setFilter ] = useState( {
		device: '',
		os: '',
		browser: '',
	} );
	const [ page, setPage ] = useState( 1 );
	const filters = useStats( 'filters', {} );
	const state = useStats( 'page-views', {
		id,
		start: range.start,
		end: range.end,
		...filter,
		page,
		per_page: 25,
	} );
	const info = state.data?.page;
	const options = ( list, all ) => [
		{ value: '', label: all },
		...( list || [] ).map( ( value ) => ( { value, label: value } ) ),
	];
	const set = ( key ) => ( value ) => {
		setFilter( ( prev ) => ( { ...prev, [ key ]: value } ) );
		setPage( 1 );
	};

	return (
		<Panel
			title={
				info
					? info.title
					: __( 'Page views', 'advanced-page-visit-counter' )
			}
			description={
				info &&
				sprintf(
					/* translators: 1: views in the period, 2: views ever. */
					__(
						'%1$s views in this period · %2$s all time',
						'advanced-page-visit-counter'
					),
					formatNumber( state.data.total ),
					formatNumber( info.all_time )
				)
			}
			actions={
				<Button variant="secondary" onClick={ onBack }>
					{ __( 'All pages', 'advanced-page-visit-counter' ) }
				</Button>
			}
		>
			<div className="apvc-filters">
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Device', 'advanced-page-visit-counter' ) }
					value={ filter.device }
					options={ options(
						filters.data?.device,
						__( 'All devices', 'advanced-page-visit-counter' )
					) }
					onChange={ set( 'device' ) }
				/>
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __(
						'Operating system',
						'advanced-page-visit-counter'
					) }
					value={ filter.os }
					options={ options(
						filters.data?.os,
						__( 'All systems', 'advanced-page-visit-counter' )
					) }
					onChange={ set( 'os' ) }
				/>
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Browser', 'advanced-page-visit-counter' ) }
					value={ filter.browser }
					options={ options(
						filters.data?.browser,
						__( 'All browsers', 'advanced-page-visit-counter' )
					) }
					onChange={ set( 'browser' ) }
				/>
			</div>
			<Loaded state={ state }>
				{ state.data?.rows?.length ? (
					<>
						<table className="apvc-table apvc-table--auto">
							<thead>
								<tr>
									<th scope="col">
										{ __(
											'Time',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col">
										{ __(
											'Device',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col">
										{ __(
											'Location',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col">
										{ __(
											'Came from',
											'advanced-page-visit-counter'
										) }
									</th>
								</tr>
							</thead>
							<tbody>
								{ state.data.rows.map( ( row ) => (
									<tr key={ row.id }>
										<td className="apvc-nowrap">
											{ row.time }
										</td>
										<td>
											<span className="apvc-cap">
												{ row.device }
											</span>
											<span className="apvc-table__meta">
												{ [ row.os, row.browser ]
													.filter( Boolean )
													.join( ' · ' ) }
											</span>
										</td>
										<td>{ row.location || '–' }</td>
										<td>
											{ row.referrer ||
												__(
													'Direct',
													'advanced-page-visit-counter'
												) }
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
						<Pagination
							page={ page }
							perPage={ 25 }
							total={ state.data.total }
							onChange={ setPage }
						/>
					</>
				) : (
					<p className="apvc-card__empty">
						{ __(
							'No views match these filters in this period.',
							'advanced-page-visit-counter'
						) }
					</p>
				) }
			</Loaded>
		</Panel>
	);
}

/**
 * One breakdown dimension as a full card.
 *
 * @param {Object} props
 * @param {Object} props.range     { start, end }.
 * @param {string} props.dimension Dimension.
 * @param {string} props.title     Heading.
 * @param {string} props.column    First column label.
 * @param {number} props.limit     Rows.
 */
function Breakdown( { range, dimension, title, column, limit = 25 } ) {
	const state = useStats( 'breakdown', {
		start: range.start,
		end: range.end,
		compare: range.compare,
		dimension,
		limit,
	} );
	return (
		<BreakdownCard
			title={ title }
			column={ column }
			state={ state }
			compare={ range.compare }
		/>
	);
}

/**
 * Devices tab: device split plus systems and browsers.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end }.
 */
function DevicesTab( { range } ) {
	const base = {
		start: range.start,
		end: range.end,
		compare: range.compare,
		limit: 25,
	};
	const devices = useStats( 'breakdown', { ...base, dimension: 'device' } );
	const browsers = useStats( 'breakdown', { ...base, dimension: 'browser' } );
	return (
		<div className="apvc-grid">
			<DevicesCard
				devices={ devices }
				browsers={ { data: { rows: [] } } }
			/>
			<Breakdown
				range={ range }
				dimension="os"
				title={ __(
					'Operating systems',
					'advanced-page-visit-counter'
				) }
				column={ __( 'System', 'advanced-page-visit-counter' ) }
			/>
			<BreakdownCard
				title={ __( 'Browsers', 'advanced-page-visit-counter' ) }
				column={ __( 'Browser', 'advanced-page-visit-counter' ) }
				state={ browsers }
				compare={ range.compare }
			/>
		</div>
	);
}

const EXPORT_FIELDS = [
	{
		value: 'post_fields',
		label: __( 'Page URL, type and author', 'advanced-page-visit-counter' ),
	},
	{
		value: 'geo_location',
		label: __( 'Location', 'advanced-page-visit-counter' ),
	},
	{
		value: 'device_data',
		label: __( 'Device and browser', 'advanced-page-visit-counter' ),
	},
	{
		value: 'referrer',
		label: __( 'Referrer', 'advanced-page-visit-counter' ),
	},
	{
		value: 'campaign',
		label: __( 'Campaign', 'advanced-page-visit-counter' ),
	},
];

/**
 * CSV export of single views (Pro).
 *
 * @param {Object} props
 * @param {Object} props.range { start, end }.
 */
function ExportTab( { range } ) {
	const exports = useApi( settings.isPremium ? 'pro/exports' : null );
	const filters = useStats( 'filters', {} );
	const [ fields, setFields ] = useState( [
		'post_fields',
		'geo_location',
		'device_data',
	] );
	const [ types, setTypes ] = useState( [] );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	if ( ! settings.isPremium ) {
		return (
			<Panel
				title={ __( 'Export to CSV', 'advanced-page-visit-counter' ) }
			>
				<p>
					<span className="apvc-badge">
						{ __( 'Pro', 'advanced-page-visit-counter' ) }
					</span>{ ' ' }
					{ __(
						'Export every view in a date range as a CSV file, with location, device, referrer and campaign columns. The file is emailed to you when it is ready.',
						'advanced-page-visit-counter'
					) }
				</p>
				{ settings.upgradeUrl && (
					<Button variant="primary" href={ settings.upgradeUrl }>
						{ __( 'See Pro plans', 'advanced-page-visit-counter' ) }
					</Button>
				) }
			</Panel>
		);
	}

	const toggle = ( list, setList, value ) => ( checked ) =>
		setList(
			checked ? [ ...list, value ] : list.filter( ( v ) => v !== value )
		);

	const create = () => {
		setBusy( true );
		setNotice( null );
		request( 'pro/exports', {
			method: 'POST',
			data: {
				start: range.start,
				end: range.end,
				post_types: types,
				fields,
			},
		} )
			.then( () => {
				setNotice( {
					status: 'success',
					text: __(
						'Export queued. It usually takes a minute or two; you will get an email with the link.',
						'advanced-page-visit-counter'
					),
				} );
				exports.reload();
			} )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( false ) );
	};

	return (
		<div className="apvc-grid">
			<Panel
				title={ __( 'New export', 'advanced-page-visit-counter' ) }
				description={ __(
					'Uses the date range at the top of the screen.',
					'advanced-page-visit-counter'
				) }
			>
				{ notice && (
					<Notice
						status={ notice.status }
						onRemove={ () => setNotice( null ) }
					>
						{ notice.text }
					</Notice>
				) }
				<fieldset className="apvc-fieldset">
					<legend>
						{ __( 'Page types', 'advanced-page-visit-counter' ) }
					</legend>
					{ ( filters.data?.post_types || [] ).map( ( type ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ type.value }
							label={ type.label }
							checked={ types.includes( type.value ) }
							onChange={ toggle( types, setTypes, type.value ) }
						/>
					) ) }
					<p className="apvc-help">
						{ __(
							'Leave all unticked to include every type.',
							'advanced-page-visit-counter'
						) }
					</p>
				</fieldset>
				<fieldset className="apvc-fieldset">
					<legend>
						{ __( 'Extra columns', 'advanced-page-visit-counter' ) }
					</legend>
					{ EXPORT_FIELDS.map( ( field ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ field.value }
							label={ field.label }
							checked={ fields.includes( field.value ) }
							onChange={ toggle(
								fields,
								setFields,
								field.value
							) }
						/>
					) ) }
				</fieldset>
				<Button
					variant="primary"
					isBusy={ busy }
					disabled={ busy }
					onClick={ create }
				>
					{ __( 'Create export', 'advanced-page-visit-counter' ) }
				</Button>
			</Panel>
			<Panel
				title={ __( 'Exports', 'advanced-page-visit-counter' ) }
				actions={
					<Button
						variant="tertiary"
						size="compact"
						onClick={ exports.reload }
					>
						{ __( 'Refresh', 'advanced-page-visit-counter' ) }
					</Button>
				}
			>
				<Loaded state={ exports }>
					{ exports.data?.exports?.length ? (
						<table className="apvc-table">
							<thead>
								<tr>
									<th scope="col">
										{ __(
											'Created',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col">
										{ __(
											'Range',
											'advanced-page-visit-counter'
										) }
									</th>
									<th scope="col" className="is-num">
										{ __(
											'File',
											'advanced-page-visit-counter'
										) }
									</th>
								</tr>
							</thead>
							<tbody>
								{ exports.data.exports.map( ( row ) => (
									<tr key={ row.id }>
										<td className="apvc-nowrap">
											{ row.date }
										</td>
										<td className="apvc-nowrap">
											{ row.range
												? `${ row.range.start } – ${ row.range.end }`
												: '–' }
										</td>
										<td className="is-num">
											{ row.url && (
												<a href={ row.url }>
													{ __(
														'Download',
														'advanced-page-visit-counter'
													) }
												</a>
											) }
											{ row.status === 'pending' &&
												__(
													'Preparing…',
													'advanced-page-visit-counter'
												) }
											{ row.status === 'missing' &&
												__(
													'File removed',
													'advanced-page-visit-counter'
												) }
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
					) : (
						<p className="apvc-card__empty">
							{ __(
								'No exports yet.',
								'advanced-page-visit-counter'
							) }
						</p>
					) }
				</Loaded>
			</Panel>
		</div>
	);
}

/**
 * The Reports screen.
 *
 * @param {Object} props
 * @param {Object} props.range { start, end }.
 */
export default function Reports( { range } ) {
	const [ urlTab, setTab ] = useUrlParam( 'tab', 'pages' );
	const [ open, setOpen ] = useUrlParam( 'view', '' );
	// 11.0 renamed the Referrers tab to Sources; old links still open it.
	const tab = urlTab === 'referrers' ? 'sources' : urlTab;

	const tabs = [
		{ name: 'pages', title: __( 'Pages', 'advanced-page-visit-counter' ) },
		{
			name: 'entry-exit',
			title: __( 'Entry & exit', 'advanced-page-visit-counter' ),
		},
		{
			name: 'sources',
			title: __( 'Sources', 'advanced-page-visit-counter' ),
		},
		{
			name: 'authors',
			title: __( 'Authors & topics', 'advanced-page-visit-counter' ),
		},
		{
			name: 'locations',
			title: __( 'Locations', 'advanced-page-visit-counter' ),
		},
		{
			name: 'devices',
			title: __( 'Devices', 'advanced-page-visit-counter' ),
		},
		/**
		 * Extra tabs from add-ons (the Pro script adds Clicks, Goals and
		 * Engagement): { name, title, render( range ) }.
		 */
		...applyFilters( 'apvc.reports.tabs', [] ),
		{
			name: 'export',
			title: __( 'Export', 'advanced-page-visit-counter' ),
		},
	];

	return (
		<main className="apvc-main">
			<TabPanel
				className="apvc-tabs"
				tabs={ tabs }
				initialTabName={
					tabs.some( ( t ) => t.name === tab ) ? tab : 'pages'
				}
				onSelect={ ( name ) => {
					if ( name !== tab ) {
						setTab( name );
						setOpen( '' );
					}
				} }
			>
				{ ( current ) => {
					switch ( current.name ) {
						case 'entry-exit':
							return <EntryExitTab range={ range } />;
						case 'sources':
							return <SourcesTab range={ range } />;
						case 'authors':
							return <AuthorsTab range={ range } />;
						case 'locations':
							return (
								<div className="apvc-grid">
									<Breakdown
										range={ range }
										dimension="country"
										title={ __(
											'Countries',
											'advanced-page-visit-counter'
										) }
										column={ __(
											'Country',
											'advanced-page-visit-counter'
										) }
									/>
									<Breakdown
										range={ range }
										dimension="state"
										title={ __(
											'Regions',
											'advanced-page-visit-counter'
										) }
										column={ __(
											'Region',
											'advanced-page-visit-counter'
										) }
									/>
									<Breakdown
										range={ range }
										dimension="city"
										title={ __(
											'Cities',
											'advanced-page-visit-counter'
										) }
										column={ __(
											'City',
											'advanced-page-visit-counter'
										) }
									/>
								</div>
							);
						case 'devices':
							return <DevicesTab range={ range } />;
						case 'export':
							return <ExportTab range={ range } />;
						case 'pages':
						default:
							if ( typeof current.render === 'function' ) {
								return current.render( range );
							}
							return open ? (
								<PageViews
									id={ parseInt( open, 10 ) }
									range={ range }
									onBack={ () => setOpen( '' ) }
								/>
							) : (
								<PagesTab
									range={ range }
									onOpen={ ( id ) => setOpen( String( id ) ) }
								/>
							);
					}
				} }
			</TabPanel>
		</main>
	);
}
