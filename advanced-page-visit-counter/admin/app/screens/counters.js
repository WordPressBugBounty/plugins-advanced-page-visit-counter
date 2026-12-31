import {
	Button,
	CheckboxControl,
	Notice,
	RangeControl,
	SelectControl,
	TabPanel,
	TextControl,
} from '@wordpress/components';
import { RawHTML, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import {
	confirmAction,
	CopyField,
	Loaded,
	Panel,
	useUrlParam,
} from '../components/ui';
import { settings } from '../utils/settings';
import { request, useApi } from '../utils/use-stats';

const DEFAULTS = {
	template: '',
	show_current_page_total_visits: true,
	counter_label: __( 'Visits:', 'advanced-page-visit-counter' ),
	show_today_visits: false,
	today_counter_label: __( 'Today:', 'advanced-page-visit-counter' ),
	show_global_visits: false,
	global_counter_label: __( 'All visits:', 'advanced-page-visit-counter' ),
	show_icon: true,
	for_specific_post: '',
	font_color: '#1e1e1e',
	background_color: '#ffffff',
	border_color: '#dcdcde',
	border_style: 'solid',
	border_size: 1,
	border_radius: 6,
	font_style: 'normal',
	padding: 10,
	width: 300,
};

/**
 * Turn the builder state into shortcode attributes (yes/empty for flags).
 *
 * @param {Object} state Builder state.
 * @return {Object} Attributes.
 */
function toAttrs( state ) {
	const attrs = {};
	Object.entries( state ).forEach( ( [ key, value ] ) => {
		if ( typeof value === 'boolean' ) {
			if ( value ) {
				attrs[ key ] = 'yes';
			}
		} else if ( value !== '' && value !== null ) {
			attrs[ key ] = value;
		}
	} );
	// Labels only for the numbers that are shown.
	[
		[ 'show_current_page_total_visits', 'counter_label' ],
		[ 'show_today_visits', 'today_counter_label' ],
		[ 'show_global_visits', 'global_counter_label' ],
	].forEach( ( [ flag, label ] ) => {
		if ( ! state[ flag ] ) {
			delete attrs[ label ];
		}
	} );
	if ( attrs.template ) {
		// A template sets its own colours and border.
		[
			'font_color',
			'background_color',
			'border_color',
			'border_style',
			'border_size',
			'border_radius',
		].forEach( ( key ) => delete attrs[ key ] );
	}
	return attrs;
}

/**
 * Every template with a preview and its shortcode.
 *
 * @param {Object}   props
 * @param {Object}   props.data   GET counters response.
 * @param {Function} props.onEdit Called with a template key to customise it.
 */
function Gallery( { data, onEdit } ) {
	return (
		<>
			<Panel
				title={ __( 'Add a counter', 'advanced-page-visit-counter' ) }
			>
				<p>
					{ __(
						'In the block editor, add the “Visit Counter” block. Anywhere else, paste one of the shortcodes below. The counter on every post is set in Settings.',
						'advanced-page-visit-counter'
					) }
				</p>
				<CopyField
					value="[apvc_widget]"
					label={ __(
						'Basic shortcode',
						'advanced-page-visit-counter'
					) }
				/>
			</Panel>
			<div className="apvc-templates">
				{ data.templates.map( ( template ) => (
					<section className="apvc-template" key={ template.key }>
						<div className="apvc-template__head">
							<h3>{ template.name }</h3>
							{ template.pro && (
								<span className="apvc-badge">
									{ __(
										'Pro',
										'advanced-page-visit-counter'
									) }
								</span>
							) }
						</div>
						<div className="apvc-template__preview">
							<RawHTML>{ template.preview }</RawHTML>
						</div>
						<CopyField
							value={ template.shortcode }
							label={ sprintf(
								/* translators: %s: template name. */
								__(
									'Shortcode for %s',
									'advanced-page-visit-counter'
								),
								template.name
							) }
						/>
						<Button
							variant="link"
							onClick={ () => onEdit( template.key ) }
						>
							{ __( 'Customise', 'advanced-page-visit-counter' ) }
						</Button>
					</section>
				) ) }
			</div>
			{ data.moreTemplates && settings.upgradeUrl && (
				<p className="apvc-help">
					{ __(
						'Pro adds 25 more templates.',
						'advanced-page-visit-counter'
					) }{ ' ' }
					<a href={ settings.upgradeUrl }>
						{ __( 'See Pro plans', 'advanced-page-visit-counter' ) }
					</a>
				</p>
			) }
		</>
	);
}

/**
 * Counter builder with a live preview.
 *
 * @param {Object}   props
 * @param {Object}   props.data     GET counters response.
 * @param {string}   props.template Template to start from.
 * @param {Function} props.onSaved  Called after saving.
 */
function Builder( { data, template, onSaved } ) {
	const [ state, setState ] = useState( { ...DEFAULTS, template } );
	const [ preview, setPreview ] = useState( null );
	const [ title, setTitle ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const attrs = toAttrs( state );
	const key = JSON.stringify( attrs );

	useEffect( () => {
		let current = true;
		const timer = setTimeout( () => {
			request( 'counters/preview', { method: 'POST', data: { attrs } } )
				.then( ( res ) => current && setPreview( res ) )
				.catch( () => current && setPreview( null ) );
		}, 300 );
		return () => {
			current = false;
			clearTimeout( timer );
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ key ] );

	const set = ( name ) => ( value ) =>
		setState( ( prev ) => ( { ...prev, [ name ]: value } ) );
	const num = ( name ) => ( value ) => set( name )( Number( value ) || 0 );

	const save = () => {
		setBusy( true );
		setNotice( null );
		request( 'counters', { method: 'POST', data: { title, attrs } } )
			.then( () => {
				setNotice( {
					status: 'success',
					text: __( 'Counter saved.', 'advanced-page-visit-counter' ),
				} );
				setTitle( '' );
				onSaved();
			} )
			.catch( ( err ) =>
				setNotice( { status: 'error', text: err.message } )
			)
			.finally( () => setBusy( false ) );
	};

	return (
		<div className="apvc-builder">
			<Panel title={ __( 'Counter', 'advanced-page-visit-counter' ) }>
				<div className="apvc-form">
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __(
							'Template',
							'advanced-page-visit-counter'
						) }
						value={ state.template }
						options={ [
							{
								value: '',
								label: __(
									'None (style it below)',
									'advanced-page-visit-counter'
								),
							},
							...data.templates.map( ( t ) => ( {
								value: t.key,
								label: t.name,
							} ) ),
						] }
						onChange={ set( 'template' ) }
					/>
					<fieldset className="apvc-fieldset">
						<legend>
							{ __( 'Show', 'advanced-page-visit-counter' ) }
						</legend>
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __(
								'Views of the page',
								'advanced-page-visit-counter'
							) }
							checked={ state.show_current_page_total_visits }
							onChange={ set( 'show_current_page_total_visits' ) }
						/>
						{ state.show_current_page_total_visits && (
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Label',
									'advanced-page-visit-counter'
								) }
								value={ state.counter_label }
								onChange={ set( 'counter_label' ) }
							/>
						) }
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __(
								'Views today',
								'advanced-page-visit-counter'
							) }
							checked={ state.show_today_visits }
							onChange={ set( 'show_today_visits' ) }
						/>
						{ state.show_today_visits && (
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Label',
									'advanced-page-visit-counter'
								) }
								value={ state.today_counter_label }
								onChange={ set( 'today_counter_label' ) }
							/>
						) }
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __(
								'Views of the whole site',
								'advanced-page-visit-counter'
							) }
							checked={ state.show_global_visits }
							onChange={ set( 'show_global_visits' ) }
						/>
						{ state.show_global_visits && (
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Label',
									'advanced-page-visit-counter'
								) }
								value={ state.global_counter_label }
								onChange={ set( 'global_counter_label' ) }
							/>
						) }
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __(
								'Eye icon',
								'advanced-page-visit-counter'
							) }
							checked={ state.show_icon }
							onChange={ set( 'show_icon' ) }
						/>
					</fieldset>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						min={ 0 }
						label={ __(
							'Count a different page (ID)',
							'advanced-page-visit-counter'
						) }
						help={ __(
							'Leave empty to count the page the counter is on.',
							'advanced-page-visit-counter'
						) }
						value={ state.for_specific_post }
						onChange={ set( 'for_specific_post' ) }
					/>
					<div className="apvc-form__grid">
						{ ! state.template && (
							<>
								<TextControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									type="color"
									label={ __(
										'Text colour',
										'advanced-page-visit-counter'
									) }
									value={ state.font_color }
									onChange={ set( 'font_color' ) }
								/>
								<TextControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									type="color"
									label={ __(
										'Background',
										'advanced-page-visit-counter'
									) }
									value={ state.background_color }
									onChange={ set( 'background_color' ) }
								/>
								<TextControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									type="color"
									label={ __(
										'Border colour',
										'advanced-page-visit-counter'
									) }
									value={ state.border_color }
									onChange={ set( 'border_color' ) }
								/>
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Border',
										'advanced-page-visit-counter'
									) }
									value={ state.border_style }
									options={ [
										'none',
										'solid',
										'dashed',
										'dotted',
										'double',
									].map( ( value ) => ( {
										value,
										label: value,
									} ) ) }
									onChange={ set( 'border_style' ) }
								/>
								<RangeControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Border width',
										'advanced-page-visit-counter'
									) }
									min={ 0 }
									max={ 20 }
									value={ state.border_size }
									onChange={ num( 'border_size' ) }
								/>
								<RangeControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Corner radius',
										'advanced-page-visit-counter'
									) }
									min={ 0 }
									max={ 40 }
									value={ state.border_radius }
									onChange={ num( 'border_radius' ) }
								/>
							</>
						) }
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __(
								'Text style',
								'advanced-page-visit-counter'
							) }
							value={ state.font_style }
							options={ [
								{
									value: 'normal',
									label: __(
										'Normal',
										'advanced-page-visit-counter'
									),
								},
								{
									value: 'bold',
									label: __(
										'Bold',
										'advanced-page-visit-counter'
									),
								},
								{
									value: 'italic',
									label: __(
										'Italic',
										'advanced-page-visit-counter'
									),
								},
							] }
							onChange={ set( 'font_style' ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							type="number"
							min={ 0 }
							label={ __(
								'Padding (px)',
								'advanced-page-visit-counter'
							) }
							value={ state.padding }
							onChange={ num( 'padding' ) }
						/>
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							type="number"
							min={ 10 }
							label={ __(
								'Width (px)',
								'advanced-page-visit-counter'
							) }
							value={ state.width }
							onChange={ num( 'width' ) }
						/>
					</div>
				</div>
			</Panel>
			<div className="apvc-builder__side">
				<Panel title={ __( 'Preview', 'advanced-page-visit-counter' ) }>
					<div className="apvc-template__preview">
						{ preview ? (
							<RawHTML>{ preview.preview }</RawHTML>
						) : (
							<span className="apvc-help">…</span>
						) }
					</div>
					{ preview && (
						<CopyField
							value={ preview.shortcode }
							label={ __(
								'Shortcode',
								'advanced-page-visit-counter'
							) }
						/>
					) }
					<p className="apvc-help">
						{ __(
							'The preview uses this site’s numbers.',
							'advanced-page-visit-counter'
						) }
					</p>
				</Panel>
				<Panel
					title={ __(
						'Save for later',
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
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Name', 'advanced-page-visit-counter' ) }
						value={ title }
						onChange={ setTitle }
					/>
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy || ! title.trim() }
						onClick={ save }
					>
						{ __( 'Save counter', 'advanced-page-visit-counter' ) }
					</Button>
				</Panel>
			</div>
		</div>
	);
}

/**
 * Counters saved from the builder.
 *
 * @param {Object}   props
 * @param {Object[]} props.saved    Saved rows.
 * @param {Function} props.onChange Called after a delete.
 */
function Saved( { saved, onChange } ) {
	const [ error, setError ] = useState( '' );
	if ( ! saved.length ) {
		return (
			<Panel>
				<p className="apvc-card__empty">
					{ __(
						'No saved counters yet. Build one in the Builder tab and save it to find it here.',
						'advanced-page-visit-counter'
					) }
				</p>
			</Panel>
		);
	}
	return (
		<Panel title={ __( 'Saved counters', 'advanced-page-visit-counter' ) }>
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }
			<table className="apvc-table apvc-table--auto">
				<thead>
					<tr>
						<th scope="col">
							{ __( 'Name', 'advanced-page-visit-counter' ) }
						</th>
						<th scope="col">
							{ __( 'Shortcode', 'advanced-page-visit-counter' ) }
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
					{ saved.map( ( row ) => (
						<tr key={ row.id }>
							<td className="apvc-table__title">
								{ row.title }
								<span className="apvc-table__meta">
									{ row.date }
								</span>
							</td>
							<td>
								<CopyField
									value={ row.shortcode }
									label={ row.title }
								/>
							</td>
							<td className="is-num">
								<Button
									variant="tertiary"
									isDestructive
									size="compact"
									onClick={ () => {
										if (
											! confirmAction(
												sprintf(
													/* translators: %s: counter name. */ __(
														'Delete “%s”? Pages that use its shortcode keep working.',
														'advanced-page-visit-counter'
													),
													row.title
												)
											)
										) {
											return;
										}
										request( `counters/${ row.id }`, {
											method: 'DELETE',
										} )
											.then( onChange )
											.catch( ( err ) =>
												setError( err.message )
											);
									} }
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
		</Panel>
	);
}

/**
 * The Counters & Blocks screen.
 */
export default function Counters() {
	const state = useApi( 'counters' );
	const [ tab, setTab ] = useUrlParam( 'tab', 'templates' );
	const [ template, setTemplate ] = useState( '' );
	const [ build, setBuild ] = useState( 0 );

	const tabs = [
		{
			name: 'templates',
			title: __( 'Templates', 'advanced-page-visit-counter' ),
		},
		{
			name: 'builder',
			title: __( 'Builder', 'advanced-page-visit-counter' ),
		},
		{
			name: 'saved',
			title: __( 'Saved', 'advanced-page-visit-counter' ),
		},
	];

	return (
		<main className="apvc-main">
			<Loaded state={ state }>
				{ state.data && (
					<TabPanel
						key={ `${ tab }-${ build }` }
						className="apvc-tabs"
						tabs={ tabs }
						initialTabName={
							tabs.some( ( t ) => t.name === tab )
								? tab
								: 'templates'
						}
						onSelect={ ( name ) => name !== tab && setTab( name ) }
					>
						{ ( current ) => {
							if ( current.name === 'builder' ) {
								return (
									<Builder
										data={ state.data }
										template={ template }
										onSaved={ state.reload }
									/>
								);
							}
							if ( current.name === 'saved' ) {
								return (
									<Saved
										saved={ state.data.saved }
										onChange={ state.reload }
									/>
								);
							}
							return (
								<Gallery
									data={ state.data }
									onEdit={ ( key ) => {
										setTemplate( key );
										setTab( 'builder' );
										setBuild( ( b ) => b + 1 );
									} }
								/>
							);
						} }
					</TabPanel>
				) }
			</Loaded>
		</main>
	);
}
