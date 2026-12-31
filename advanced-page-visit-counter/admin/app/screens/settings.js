import {
	Button,
	CheckboxControl,
	ColorPicker,
	Dropdown,
	FormTokenField,
	Modal,
	Notice,
	RadioControl,
	RangeControl,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

import { confirmAction, Loaded, Panel } from '../components/ui';
import { settings } from '../utils/settings';
import { request, useApi } from '../utils/use-stats';

const on = ( value ) => value === 'on';
const flag = ( checked ) => ( checked ? 'on' : '' );

/**
 * One settings group: keeps a draft, saves and resets it.
 *
 * @param {Object}   props
 * @param {string}   props.group       Group id.
 * @param {string}   props.title       Heading.
 * @param {string}   props.description Line under the heading.
 * @param {Object}   props.initial     Saved values.
 * @param {Function} props.onSaved     Called with the saved values.
 * @param {Function} props.children    Render prop: ( values, set ) => fields.
 * @param {boolean}  props.canReset    Show a reset button.
 */
function Group( {
	group,
	title,
	description,
	initial,
	onSaved,
	children,
	canReset = true,
} ) {
	const [ values, setValues ] = useState( initial );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const dirty = JSON.stringify( values ) !== JSON.stringify( initial );

	useEffect( () => setValues( initial ), [ initial ] );

	const set = ( key ) => ( value ) =>
		setValues( ( prev ) => ( { ...prev, [ key ]: value } ) );

	const send = ( route, data, message ) => {
		setBusy( true );
		setNotice( null );
		request( route, { method: 'POST', data } )
			.then( ( res ) => {
				onSaved( res.values );
				setNotice( { status: 'success', text: message } );
			} )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( false ) );
	};

	return (
		<Panel title={ title } description={ description }>
			<div className="apvc-form">{ children( values, set ) }</div>
			{ notice && (
				<Notice
					status={ notice.status }
					onRemove={ () => setNotice( null ) }
				>
					{ notice.text }
				</Notice>
			) }
			<div className="apvc-form__actions">
				<Button
					variant="primary"
					isBusy={ busy }
					disabled={ busy || ! dirty }
					onClick={ () =>
						send(
							'settings',
							{ group, values },
							__(
								'Settings saved.',
								'advanced-page-visit-counter'
							)
						)
					}
				>
					{ __( 'Save changes', 'advanced-page-visit-counter' ) }
				</Button>
				{ canReset && (
					<Button
						variant="tertiary"
						disabled={ busy }
						onClick={ () => {
							if (
								confirmAction(
									__(
										'Put these settings back to their defaults?',
										'advanced-page-visit-counter'
									)
								)
							) {
								send(
									'settings/reset',
									{ group },
									__(
										'Defaults restored.',
										'advanced-page-visit-counter'
									)
								);
							}
						} }
					>
						{ __(
							'Reset to defaults',
							'advanced-page-visit-counter'
						) }
					</Button>
				) }
			</div>
		</Panel>
	);
}

/**
 * Token field over a fixed list of { value, label } choices.
 *
 * @param {Object}   props
 * @param {string}   props.label    Label.
 * @param {string}   props.help     Help line.
 * @param {Object[]} props.choices  Choices.
 * @param {string[]} props.value    Chosen values.
 * @param {Function} props.onChange Called with values.
 */
function ChoiceTokens( { label, help, choices, value, onChange } ) {
	const byValue = Object.fromEntries(
		choices.map( ( c ) => [ c.value, c.label ] )
	);
	const byLabel = Object.fromEntries(
		choices.map( ( c ) => [ c.label, c.value ] )
	);
	return (
		<div>
			<FormTokenField
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				__experimentalExpandOnFocus
				label={ label }
				value={ value.map( ( v ) => byValue[ v ] || v ) }
				suggestions={ choices.map( ( c ) => c.label ) }
				onChange={ ( tokens ) =>
					onChange(
						tokens
							.map( ( t ) => byLabel[ t ] )
							.filter( ( v ) => v !== undefined )
					)
				}
				__experimentalValidateInput={ ( t ) => t in byLabel }
			/>
			{ help && <p className="apvc-help">{ help }</p> }
		</div>
	);
}

/**
 * Token field that searches users or posts as you type.
 *
 * @param {Object}   props
 * @param {string}   props.type     users or posts.
 * @param {string}   props.label    Label.
 * @param {string}   props.help     Help line.
 * @param {Object[]} props.initial  Labels of saved values.
 * @param {string[]} props.value    Chosen ids.
 * @param {Function} props.onChange Called with ids.
 */
function SearchTokens( { type, label, help, initial, value, onChange } ) {
	const known = useRef(
		Object.fromEntries( initial.map( ( c ) => [ c.value, c.label ] ) )
	);
	const [ suggestions, setSuggestions ] = useState( [] );
	const timer = useRef();

	const search = ( text ) => {
		clearTimeout( timer.current );
		if ( text.length < 2 ) {
			return;
		}
		timer.current = setTimeout( () => {
			request( 'settings/search', { query: { type, search: text } } )
				.then( ( res ) => {
					res.items.forEach( ( item ) => {
						known.current[ item.value ] = item.label;
					} );
					setSuggestions( res.items.map( ( item ) => item.label ) );
				} )
				.catch( () => setSuggestions( [] ) );
		}, 250 );
	};
	const idFor = ( text ) =>
		Object.keys( known.current ).find(
			( id ) => known.current[ id ] === text
		);

	return (
		<div>
			<FormTokenField
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ label }
				value={ value.map(
					( id ) => known.current[ id ] || `#${ id }`
				) }
				suggestions={ suggestions }
				onInputChange={ search }
				onChange={ ( tokens ) =>
					onChange(
						tokens
							.map( ( t ) =>
								typeof t === 'string' && t.startsWith( '#' )
									? t.slice( 1 )
									: idFor( t )
							)
							.filter( Boolean )
					)
				}
				__experimentalValidateInput={ ( t ) => !! idFor( t ) }
			/>
			{ help && <p className="apvc-help">{ help }</p> }
		</div>
	);
}

/**
 * One IP address per line. Keeps the typed text so new lines survive.
 *
 * @param {Object}   props
 * @param {string[]} props.value    Saved addresses.
 * @param {Function} props.onChange Called with addresses.
 */
function IpField( { value, onChange } ) {
	const [ text, setText ] = useState( value.join( '\n' ) );
	return (
		<TextareaControl
			__nextHasNoMarginBottom
			label={ __(
				'Do not count these IP addresses',
				'advanced-page-visit-counter'
			) }
			help={ __(
				'One per line. IPv4 and IPv6 are supported.',
				'advanced-page-visit-counter'
			) }
			rows={ 3 }
			value={ text }
			onChange={ ( next ) => {
				setText( next );
				onChange( next.split( /[\s,]+/ ).filter( Boolean ) );
			} }
		/>
	);
}

/**
 * Colour swatch that opens a picker.
 *
 * @param {Object}   props
 * @param {string}   props.label    Label.
 * @param {string}   props.value    Hex colour.
 * @param {Function} props.onChange Called with hex.
 */
function ColorField( { label, value, onChange } ) {
	return (
		<div className="apvc-color">
			<span className="apvc-color__label">{ label }</span>
			<Dropdown
				popoverProps={ { placement: 'bottom-start' } }
				renderToggle={ ( { isOpen, onToggle } ) => (
					<Button
						variant="secondary"
						onClick={ onToggle }
						aria-expanded={ isOpen }
						className="apvc-color__toggle"
					>
						<span
							className="apvc-color__swatch"
							style={ { background: value } }
						/>
						{ value }
					</Button>
				) }
				renderContent={ () => (
					<ColorPicker
						color={ value }
						enableAlpha
						onChange={ onChange }
					/>
				) }
			/>
		</div>
	);
}

/**
 * Location database status and update button.
 *
 * @param {Object} props
 * @param {Object} props.geo { present, updated, downloading }.
 */
function GeoCard( { geo } ) {
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	let status = __(
		'Not installed. Visits are counted, but without country, region or city.',
		'advanced-page-visit-counter'
	);
	if ( geo.present ) {
		status = geo.updated
			? sprintf(
					/* translators: %s: date. */
					__(
						'Installed, last updated %s.',
						'advanced-page-visit-counter'
					),
					geo.updated
			  )
			: __( 'Installed.', 'advanced-page-visit-counter' );
	}
	if ( geo.downloading ) {
		status = __( 'Downloading…', 'advanced-page-visit-counter' );
	}
	return (
		<Panel
			title={ __( 'Location database', 'advanced-page-visit-counter' ) }
			description={ __(
				'A free GeoLite2 database turns visitor IP addresses into a country, region and city on your own server. IP addresses are not stored.',
				'advanced-page-visit-counter'
			) }
		>
			<p>{ status }</p>
			{ notice && (
				<Notice
					status={ notice.status }
					onRemove={ () => setNotice( null ) }
				>
					{ notice.text }
				</Notice>
			) }
			<Button
				variant="secondary"
				isBusy={ busy }
				disabled={ busy || geo.downloading }
				onClick={ () => {
					setBusy( true );
					request( 'tools/geo-update', { method: 'POST' } )
						.then( () =>
							setNotice( {
								status: 'success',
								text: __(
									'Download started. It runs in the background and takes a minute or two.',
									'advanced-page-visit-counter'
								),
							} )
						)
						.catch( ( err ) =>
							setNotice( { status: 'error', text: err.message } )
						)
						.finally( () => setBusy( false ) );
				} }
			>
				{ geo.present
					? __( 'Update now', 'advanced-page-visit-counter' )
					: __( 'Download now', 'advanced-page-visit-counter' ) }
			</Button>
		</Panel>
	);
}

/**
 * Delete every recorded visit, after typing DELETE.
 */
function DangerZone() {
	const [ text, setText ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	return (
		<Panel
			className="apvc-danger"
			title={ __(
				'Delete all statistics',
				'advanced-page-visit-counter'
			) }
			description={ __(
				'Removes every recorded view, visit, referrer and location. Settings and saved counters stay. This cannot be undone.',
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
			<div className="apvc-inline">
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __(
						'Type DELETE to confirm',
						'advanced-page-visit-counter'
					) }
					value={ text }
					onChange={ setText }
					autoComplete="off"
				/>
				<Button
					variant="primary"
					isDestructive
					isBusy={ busy }
					disabled={ busy || text !== 'DELETE' }
					onClick={ () => {
						setBusy( true );
						request( 'tools/delete-all', {
							method: 'POST',
							data: { confirm: text },
						} )
							.then( () => {
								setText( '' );
								setNotice( {
									status: 'success',
									text: __(
										'All statistics were deleted.',
										'advanced-page-visit-counter'
									),
								} );
							} )
							.catch( ( err ) =>
								setNotice( {
									status: 'error',
									text: err.message,
								} )
							)
							.finally( () => setBusy( false ) );
					} }
				>
					{ __(
						'Delete all statistics',
						'advanced-page-visit-counter'
					) }
				</Button>
			</div>
		</Panel>
	);
}

/**
 * The Settings screen.
 */
export default function Settings() {
	const state = useApi( 'settings' );
	const [ saved, setSaved ] = useState( null );

	useEffect( () => {
		if ( state.data ) {
			setSaved( state.data.values );
		}
	}, [ state.data ] );

	const update = ( group ) => ( values ) =>
		setSaved( ( prev ) => ( { ...prev, [ group ]: values } ) );
	const choices = state.data?.choices;

	return (
		<main className="apvc-main">
			<Loaded state={ state }>
				{ saved && (
					<div className="apvc-settings">
						<Group
							group="tracking"
							title={ __(
								'Tracking',
								'advanced-page-visit-counter'
							) }
							description={ __(
								'What is counted, and who is left out.',
								'advanced-page-visit-counter'
							) }
							initial={ saved.tracking }
							onSaved={ update( 'tracking' ) }
						>
							{ ( values, set ) => (
								<>
									<ToggleControl
										__nextHasNoMarginBottom
										label={ __(
											'Count visits',
											'advanced-page-visit-counter'
										) }
										help={ __(
											'Turn off to pause tracking without losing your statistics.',
											'advanced-page-visit-counter'
										) }
										checked={ on(
											values.apvc_enable_counter
										) }
										onChange={ ( v ) =>
											set( 'apvc_enable_counter' )(
												flag( v )
											)
										}
									/>
									<fieldset className="apvc-fieldset">
										<legend>
											{ __(
												'Count these content types',
												'advanced-page-visit-counter'
											) }
										</legend>
										<div className="apvc-checks">
											{ choices.post_types.map(
												( type ) => (
													<CheckboxControl
														__nextHasNoMarginBottom
														key={ type.value }
														label={ type.label }
														checked={ values.apvc_post_types.includes(
															type.value
														) }
														onChange={ (
															checked
														) =>
															set(
																'apvc_post_types'
															)(
																checked
																	? [
																			...values.apvc_post_types,
																			type.value,
																	  ]
																	: values.apvc_post_types.filter(
																			(
																				v
																			) =>
																				v !==
																				type.value
																	  )
															)
														}
													/>
												)
											) }
										</div>
									</fieldset>
									<SearchTokens
										type="users"
										label={ __(
											'Do not count these users',
											'advanced-page-visit-counter'
										) }
										help={ __(
											'Type at least two letters of a name or username.',
											'advanced-page-visit-counter'
										) }
										initial={ choices.chosen.users }
										value={ values.apvc_exclude_users }
										onChange={ set( 'apvc_exclude_users' ) }
									/>
									<SearchTokens
										type="posts"
										label={ __(
											'Do not count these pages',
											'advanced-page-visit-counter'
										) }
										help={ __(
											'Type at least two letters of a title.',
											'advanced-page-visit-counter'
										) }
										initial={ choices.chosen.posts }
										value={ values.apvc_exclude_posts }
										onChange={ set( 'apvc_exclude_posts' ) }
									/>
									<IpField
										value={ values.apvc_exclude_ips }
										onChange={ set( 'apvc_exclude_ips' ) }
									/>
								</>
							) }
						</Group>

						<Group
							group="advanced"
							title={ __(
								'Counting rules',
								'advanced-page-visit-counter'
							) }
							initial={ saved.advanced }
							onSaved={ update( 'advanced' ) }
						>
							{ ( values, set ) => (
								<>
									<ToggleControl
										__nextHasNoMarginBottom
										label={ __(
											'Count signed-in users only',
											'advanced-page-visit-counter'
										) }
										checked={ on(
											values.apvc_track_loggedin_users
										) }
										onChange={ ( v ) =>
											set( 'apvc_track_loggedin_users' )(
												flag( v )
											)
										}
									/>
									<ToggleControl
										__nextHasNoMarginBottom
										label={ __(
											'Show short numbers on counters (1,200 → 1.2K)',
											'advanced-page-visit-counter'
										) }
										checked={ on(
											values.apvc_show_shorthand_counter
										) }
										onChange={ ( v ) =>
											set(
												'apvc_show_shorthand_counter'
											)( flag( v ) )
										}
									/>
								</>
							) }
						</Group>

						<Group
							group="widget"
							title={ __(
								'Counter on posts',
								'advanced-page-visit-counter'
							) }
							description={ __(
								'Adds a counter above or below the content of the counted types. Counters placed with the block or shortcode have their own options.',
								'advanced-page-visit-counter'
							) }
							initial={ saved.widget }
							onSaved={ update( 'widget' ) }
						>
							{ ( values, set ) => (
								<>
									<RadioControl
										label={ __(
											'Show the counter',
											'advanced-page-visit-counter'
										) }
										selected={ values.apvc_widget_display }
										options={ [
											{
												value: 'disable',
												label: __(
													'Nowhere',
													'advanced-page-visit-counter'
												),
											},
											{
												value: 'above_the_content',
												label: __(
													'Above the content',
													'advanced-page-visit-counter'
												),
											},
											{
												value: 'below_the_content',
												label: __(
													'Below the content',
													'advanced-page-visit-counter'
												),
											},
										] }
										onChange={ set(
											'apvc_widget_display'
										) }
									/>
									{ values.apvc_widget_display !==
										'disable' && (
										<CounterStyle
											values={ values }
											set={ set }
										/>
									) }
								</>
							) }
						</Group>

						{ saved.widget.apvc_widget_display !== 'disable' && (
							<>
								<Group
									group="visibility"
									title={ __(
										'Numbers on the counter',
										'advanced-page-visit-counter'
									) }
									initial={ saved.visibility }
									onSaved={ update( 'visibility' ) }
								>
									{ ( values, set ) => (
										<>
											<CheckboxControl
												__nextHasNoMarginBottom
												label={ __(
													'Views of this page',
													'advanced-page-visit-counter'
												) }
												checked={ on(
													values.apvc_total_visits_cr_page
												) }
												onChange={ ( v ) =>
													set(
														'apvc_total_visits_cr_page'
													)( flag( v ) )
												}
											/>
											<CheckboxControl
												__nextHasNoMarginBottom
												label={ __(
													'Views of this page today',
													'advanced-page-visit-counter'
												) }
												checked={ on(
													values.apvc_show_today_counts
												) }
												onChange={ ( v ) =>
													set(
														'apvc_show_today_counts'
													)( flag( v ) )
												}
											/>
											<CheckboxControl
												__nextHasNoMarginBottom
												label={ __(
													'Views of the whole site',
													'advanced-page-visit-counter'
												) }
												checked={ on(
													values.apvc_show_total_counts
												) }
												onChange={ ( v ) =>
													set(
														'apvc_show_total_counts'
													)( flag( v ) )
												}
											/>
										</>
									) }
								</Group>
								<Group
									group="template"
									title={ __(
										'Counter template',
										'advanced-page-visit-counter'
									) }
									description={ __(
										'A template replaces the colours and border set above.',
										'advanced-page-visit-counter'
									) }
									initial={ saved.template }
									onSaved={ update( 'template' ) }
								>
									{ ( values, set ) => (
										<SelectControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											label={ __(
												'Template',
												'advanced-page-visit-counter'
											) }
											value={
												values.apvc_widget_templates
											}
											options={ [
												{
													value: '-',
													label: __(
														'None (use the style above)',
														'advanced-page-visit-counter'
													),
												},
												...choices.templates,
											] }
											onChange={ set(
												'apvc_widget_templates'
											) }
										/>
									) }
								</Group>
							</>
						) }

						{ saved.premium && (
							<Group
								group="premium"
								title={ __(
									'Who sees counters',
									'advanced-page-visit-counter'
								) }
								initial={ saved.premium }
								onSaved={ update( 'premium' ) }
							>
								{ ( values, set ) => (
									<>
										<ToggleControl
											__nextHasNoMarginBottom
											label={ __(
												'Hide every counter shortcode and block',
												'advanced-page-visit-counter'
											) }
											checked={ on(
												values.apvc_hide_shortcode_to_all
											) }
											onChange={ ( v ) =>
												set(
													'apvc_hide_shortcode_to_all'
												)( flag( v ) )
											}
										/>
										<SelectControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											label={ __(
												'Hide the counter on posts from',
												'advanced-page-visit-counter'
											) }
											value={ values.apvc_widget_stat }
											options={ [
												{
													value: 'disable',
													label: __(
														'Nobody',
														'advanced-page-visit-counter'
													),
												},
												{
													value: 'hide_for_guest_users',
													label: __(
														'Visitors who are not signed in',
														'advanced-page-visit-counter'
													),
												},
												{
													value: 'hide_for_loggedin_users',
													label: __(
														'Signed-in users',
														'advanced-page-visit-counter'
													),
												},
											] }
											onChange={ set(
												'apvc_widget_stat'
											) }
										/>
										<ChoiceTokens
											label={ __(
												'Hide counters from these roles',
												'advanced-page-visit-counter'
											) }
											choices={ choices.roles }
											value={
												values.apvc_hide_widget_byrole
											}
											onChange={ set(
												'apvc_hide_widget_byrole'
											) }
										/>
										<ChoiceTokens
											label={ __(
												'Do not count visits from these countries',
												'advanced-page-visit-counter'
											) }
											help={ __(
												'Needs the location database.',
												'advanced-page-visit-counter'
											) }
											choices={ choices.countries }
											value={ values.apvc_country_list }
											onChange={ set(
												'apvc_country_list'
											) }
										/>
									</>
								) }
							</Group>
						) }

						<Group
							group="data"
							title={ __(
								'Data and privacy',
								'advanced-page-visit-counter'
							) }
							initial={ saved.data }
							onSaved={ update( 'data' ) }
							canReset={ false }
						>
							{ ( values, set ) => (
								<>
									<SelectControl
										__nextHasNoMarginBottom
										__next40pxDefaultSize
										label={ __(
											'Keep detailed visit data for',
											'advanced-page-visit-counter'
										) }
										help={ __(
											'Older views and visits are deleted once a day. Page totals stay.',
											'advanced-page-visit-counter'
										) }
										value={ String(
											values.retention_months
										) }
										options={ [ 0, 3, 6, 12, 24, 36 ].map(
											( months ) => ( {
												value: String( months ),
												label: months
													? sprintf(
															/* translators: %d: number of months. */
															__(
																'%d months',
																'advanced-page-visit-counter'
															),
															months
													  )
													: __(
															'Forever',
															'advanced-page-visit-counter'
													  ),
											} )
										) }
										onChange={ ( v ) =>
											set( 'retention_months' )(
												parseInt( v, 10 )
											)
										}
									/>
									<ToggleControl
										__nextHasNoMarginBottom
										label={ __(
											'Delete all plugin data when the plugin is deleted',
											'advanced-page-visit-counter'
										) }
										checked={ on(
											values.delete_on_uninstall
										) }
										onChange={ ( v ) =>
											set( 'delete_on_uninstall' )(
												flag( v )
											)
										}
									/>
								</>
							) }
						</Group>

						<Group
							group="email"
							title={ __(
								'Email reports',
								'advanced-page-visit-counter'
							) }
							description={ __(
								'A summary of views, top pages and traffic sources, with the change since the period before.',
								'advanced-page-visit-counter'
							) }
							initial={ saved.email }
							onSaved={ update( 'email' ) }
						>
							{ ( values, set ) => (
								<EmailFields values={ values } set={ set } />
							) }
						</Group>

						{ applyFilters( 'apvc.settings.panels', [] ).map(
							( Extra, i ) => (
								<Extra key={ i } />
							)
						) }

						<GeoCard geo={ state.data.geo } />
						<DangerZone />
						{ ! settings.isPremium && settings.upgradeUrl && (
							<p className="apvc-help">
								{ __(
									'Pro adds link and download clicks, goals, time on page and scroll depth, role and country rules, real-time stats, campaigns, WooCommerce reports and CSV export.',
									'advanced-page-visit-counter'
								) }{ ' ' }
								<a href={ settings.upgradeUrl }>
									{ __(
										'See Pro plans',
										'advanced-page-visit-counter'
									) }
								</a>
							</p>
						) }
					</div>
				) }
			</Loaded>
		</main>
	);
}

const EMAIL_SECTIONS = [
	{ value: 'totals', label: __( 'Totals', 'advanced-page-visit-counter' ) },
	{ value: 'pages', label: __( 'Top pages', 'advanced-page-visit-counter' ) },
	{
		value: 'sources',
		label: __( 'Traffic sources', 'advanced-page-visit-counter' ),
	},
	{
		value: 'entry',
		label: __( 'Entry pages', 'advanced-page-visit-counter' ),
	},
	{
		value: 'countries',
		label: __( 'Countries', 'advanced-page-visit-counter' ),
	},
];

/**
 * Fields of the email reports group, with preview and test buttons.
 *
 * @param {Object}   props
 * @param {Object}   props.values Draft values.
 * @param {Function} props.set    Setter factory.
 */
function EmailFields( { values, set } ) {
	const [ preview, setPreview ] = useState( null );
	const [ busy, setBusy ] = useState( '' );
	const [ notice, setNotice ] = useState( null );

	const showPreview = () => {
		setBusy( 'preview' );
		setNotice( null );
		request( 'email-reports/preview' )
			.then( setPreview )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( '' ) );
	};
	const sendTest = () => {
		setBusy( 'test' );
		setNotice( null );
		request( 'email-reports/test', { method: 'POST' } )
			.then( ( res ) =>
				setNotice( { status: 'success', text: res.message } )
			)
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( '' ) );
	};

	return (
		<>
			<ToggleControl
				__nextHasNoMarginBottom
				label={
					values.frequency === 'monthly'
						? __(
								'Send a monthly report',
								'advanced-page-visit-counter'
						  )
						: __(
								'Send a weekly report',
								'advanced-page-visit-counter'
						  )
				}
				help={
					values.frequency === 'monthly'
						? sprintf(
								/* translators: %s: email address. */
								__(
									'Sent to %s at 8:00 on the 1st of each month, for the month before.',
									'advanced-page-visit-counter'
								),
								values.admin
						  )
						: sprintf(
								/* translators: %s: email address. */
								__(
									'Sent to %s at 8:00 on the first day of the week, for the seven days before. The address and first day of the week are in Settings > General.',
									'advanced-page-visit-counter'
								),
								values.admin
						  )
				}
				checked={ on( values.enabled ) }
				onChange={ ( v ) => set( 'enabled' )( flag( v ) ) }
			/>
			{ settings.isPremium ? (
				<>
					<RadioControl
						label={ __(
							'How often',
							'advanced-page-visit-counter'
						) }
						selected={ values.frequency }
						options={ [
							{
								value: 'weekly',
								label: __(
									'Weekly',
									'advanced-page-visit-counter'
								),
							},
							{
								value: 'monthly',
								label: __(
									'Monthly',
									'advanced-page-visit-counter'
								),
							},
						] }
						onChange={ set( 'frequency' ) }
					/>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __(
							'Also send to',
							'advanced-page-visit-counter'
						) }
						help={ __(
							'Up to 10 email addresses, separated by commas.',
							'advanced-page-visit-counter'
						) }
						rows={ 2 }
						value={ values.recipients }
						onChange={ set( 'recipients' ) }
					/>
					<fieldset className="apvc-fieldset">
						<legend>
							{ __(
								'Sections in the report',
								'advanced-page-visit-counter'
							) }
						</legend>
						<div className="apvc-checks">
							{ EMAIL_SECTIONS.map( ( section ) => (
								<CheckboxControl
									__nextHasNoMarginBottom
									key={ section.value }
									label={ section.label }
									checked={ values.sections.includes(
										section.value
									) }
									onChange={ ( checked ) =>
										set( 'sections' )(
											checked
												? EMAIL_SECTIONS.map(
														( s ) => s.value
												  ).filter(
														( v ) =>
															v ===
																section.value ||
															values.sections.includes(
																v
															)
												  )
												: values.sections.filter(
														( v ) =>
															v !== section.value
												  )
										)
									}
								/>
							) ) }
						</div>
					</fieldset>
				</>
			) : (
				settings.upgradeUrl && (
					<p className="apvc-help">
						{ __(
							'Pro adds monthly reports, more recipients and a choice of sections.',
							'advanced-page-visit-counter'
						) }
					</p>
				)
			) }
			<div className="apvc-inline-actions">
				<Button
					variant="secondary"
					isBusy={ busy === 'preview' }
					disabled={ !! busy }
					onClick={ showPreview }
				>
					{ __( 'Preview', 'advanced-page-visit-counter' ) }
				</Button>
				<Button
					variant="secondary"
					isBusy={ busy === 'test' }
					disabled={ !! busy }
					onClick={ sendTest }
				>
					{ __( 'Send me a test', 'advanced-page-visit-counter' ) }
				</Button>
				<span className="apvc-help">
					{ __(
						'Uses the saved settings and the last full period.',
						'advanced-page-visit-counter'
					) }
				</span>
			</div>
			{ notice && (
				<Notice
					status={ notice.status }
					onRemove={ () => setNotice( null ) }
				>
					{ notice.text }
				</Notice>
			) }
			{ preview && (
				<Modal
					title={ preview.subject }
					onRequestClose={ () => setPreview( null ) }
					size="large"
				>
					<p className="apvc-help">
						{ sprintf(
							/* translators: %s: list of email addresses. */
							__( 'To: %s', 'advanced-page-visit-counter' ),
							preview.recipients.join( ', ' )
						) }
					</p>
					<iframe
						className="apvc-email-preview"
						title={ __(
							'Email preview',
							'advanced-page-visit-counter'
						) }
						srcDoc={ preview.html }
						sandbox=""
					/>
				</Modal>
			) }
		</>
	);
}

/**
 * Style fields of the counter on posts.
 *
 * @param {Object}   props
 * @param {Object}   props.values Draft values.
 * @param {Function} props.set    Setter factory.
 */
function CounterStyle( { values, set } ) {
	const num = ( key ) => ( v ) => set( key )( Number( v ) || 0 );
	return (
		<div className="apvc-form__grid">
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Alignment', 'advanced-page-visit-counter' ) }
				value={ values.apvc_widget_display_fe }
				options={ [
					{
						value: 'left',
						label: __( 'Left', 'advanced-page-visit-counter' ),
					},
					{
						value: 'center',
						label: __( 'Center', 'advanced-page-visit-counter' ),
					},
					{
						value: 'right',
						label: __( 'Right', 'advanced-page-visit-counter' ),
					},
				] }
				onChange={ set( 'apvc_widget_display_fe' ) }
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				type="number"
				min={ 10 }
				max={ 5000 }
				label={ __( 'Width (px)', 'advanced-page-visit-counter' ) }
				value={ values.apvc_widget_width }
				onChange={ num( 'apvc_widget_width' ) }
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				type="number"
				min={ 0 }
				max={ 1000 }
				label={ __( 'Padding (px)', 'advanced-page-visit-counter' ) }
				value={ values.apvc_widget_padding }
				onChange={ num( 'apvc_widget_padding' ) }
			/>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Text style', 'advanced-page-visit-counter' ) }
				value={ values.apvc_default_font_style }
				options={ [
					{
						value: 'normal',
						label: __( 'Normal', 'advanced-page-visit-counter' ),
					},
					{
						value: 'bold',
						label: __( 'Bold', 'advanced-page-visit-counter' ),
					},
					{
						value: 'italic',
						label: __( 'Italic', 'advanced-page-visit-counter' ),
					},
				] }
				onChange={ set( 'apvc_default_font_style' ) }
			/>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Border', 'advanced-page-visit-counter' ) }
				value={ values.apvc_default_border_style }
				options={ [ 'none', 'solid', 'dashed', 'dotted', 'double' ].map(
					( value ) => ( { value, label: value } )
				) }
				onChange={ set( 'apvc_default_border_style' ) }
			/>
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Border width', 'advanced-page-visit-counter' ) }
				min={ 0 }
				max={ 20 }
				value={ values.apvc_default_border_width }
				onChange={ num( 'apvc_default_border_width' ) }
			/>
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Corner radius', 'advanced-page-visit-counter' ) }
				min={ 0 }
				max={ 20 }
				value={ values.apvc_default_border_radius }
				onChange={ num( 'apvc_default_border_radius' ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show the eye icon',
					'advanced-page-visit-counter'
				) }
				checked={ on( values.apvc_show_icon ) }
				onChange={ ( v ) => set( 'apvc_show_icon' )( flag( v ) ) }
			/>
			<ColorField
				label={ __( 'Text colour', 'advanced-page-visit-counter' ) }
				value={ values.apvc_default_counter_text_color }
				onChange={ set( 'apvc_default_counter_text_color' ) }
			/>
			<ColorField
				label={ __( 'Border colour', 'advanced-page-visit-counter' ) }
				value={ values.apvc_default_counter_border_color }
				onChange={ set( 'apvc_default_counter_border_color' ) }
			/>
			<ColorField
				label={ __( 'Background', 'advanced-page-visit-counter' ) }
				value={ values.apvc_default_background_color }
				onChange={ set( 'apvc_default_background_color' ) }
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __(
					'Page views label',
					'advanced-page-visit-counter'
				) }
				value={ values.apvc_default_label }
				onChange={ set( 'apvc_default_label' ) }
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Today label', 'advanced-page-visit-counter' ) }
				value={ values.apvc_today_label }
				onChange={ set( 'apvc_today_label' ) }
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __(
					'Whole site label',
					'advanced-page-visit-counter'
				) }
				value={ values.apvc_total_counts_label }
				onChange={ set( 'apvc_total_counts_label' ) }
			/>
		</div>
	);
}
