/**
 * "Page visits" panel in the block editor's post sidebar.
 */
import apiFetch from '@wordpress/api-fetch';
import { Notice, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import { addQueryArgs } from '@wordpress/url';

import './style.scss';

const config = {
	namespace: 'apvc/v1',
	locale: 'en-US',
	reportsUrl: '',
	...( window.apvcEditor || {} ),
};
const number = new Intl.NumberFormat( config.locale );
const share = new Intl.NumberFormat( config.locale, {
	style: 'percent',
	maximumFractionDigits: 0,
} );
const percent = new Intl.NumberFormat( config.locale, {
	style: 'percent',
	maximumFractionDigits: 0,
	signDisplay: 'exceptZero',
} );

/**
 * Small area chart of views per day.
 *
 * @param {Object}   props
 * @param {number[]} props.values Views per day.
 * @param {string}   props.label  Accessible description.
 */
function Sparkline( { values, label } ) {
	const width = 240;
	const height = 48;
	const max = Math.max( 1, ...values );
	const step = values.length > 1 ? width / ( values.length - 1 ) : width;
	const points = values.map(
		( v, i ) =>
			`${ ( i * step ).toFixed( 1 ) },${ (
				height -
				2 -
				( v / max ) * ( height - 4 )
			).toFixed( 1 ) }`
	);
	return (
		<svg
			className="apvc-panel__spark"
			viewBox={ `0 0 ${ width } ${ height }` }
			preserveAspectRatio="none"
			role="img"
			aria-label={ label }
		>
			<path
				d={ `M0,${ height } L${ points.join(
					' L'
				) } L${ width },${ height } Z` }
				className="apvc-panel__area"
			/>
			<polyline
				points={ points.join( ' ' ) }
				className="apvc-panel__line"
			/>
		</svg>
	);
}

/**
 * The panel's body.
 */
function PostStats() {
	const { postId, isPublished } = useSelect( ( select ) => {
		const editor = select( editorStore );
		return {
			postId: editor.getCurrentPostId(),
			isPublished: [ 'publish', 'private' ].includes(
				editor.getEditedPostAttribute( 'status' )
			),
		};
	}, [] );
	const [ state, setState ] = useState( { data: null, error: '' } );

	useEffect( () => {
		if ( ! postId || ! isPublished ) {
			return;
		}
		let current = true;
		apiFetch( { path: `/${ config.namespace }/stats/post/${ postId }` } )
			.then( ( data ) => current && setState( { data, error: '' } ) )
			.catch(
				( err ) =>
					current &&
					setState( {
						data: null,
						error:
							err?.code === 'rest_forbidden'
								? ''
								: err?.message || String( err ),
					} )
			);
		return () => {
			current = false;
		};
	}, [ postId, isPublished ] );

	if ( ! isPublished ) {
		return (
			<p className="apvc-panel__muted">
				{ __(
					'Views are counted once this is published.',
					'advanced-page-visit-counter'
				) }
			</p>
		);
	}
	if ( state.error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ state.error }
			</Notice>
		);
	}
	if ( ! state.data ) {
		return <Spinner />;
	}

	const data = state.data;
	const diff =
		data.previous > 0
			? ( data.views - data.previous ) / data.previous
			: null;
	let direction = 'flat';
	if ( diff > 0.0005 ) {
		direction = 'up';
	} else if ( diff < -0.0005 ) {
		direction = 'down';
	}
	const sources = data.sources.filter( ( s ) => s.visits > 0 );
	const visits = sources.reduce( ( sum, s ) => sum + s.visits, 0 );
	const peak = Math.max( 0, ...data.daily.views );

	return (
		<div className="apvc-panel">
			<dl className="apvc-panel__nums">
				<div>
					<dt>{ __( 'All time', 'advanced-page-visit-counter' ) }</dt>
					<dd>{ number.format( data.all_time ) }</dd>
				</div>
				<div>
					<dt>{ __( 'Today', 'advanced-page-visit-counter' ) }</dt>
					<dd>{ number.format( data.today ) }</dd>
				</div>
			</dl>
			<div className="apvc-panel__period">
				<span>
					{ sprintf(
						/* translators: %s: number of views. */
						_n(
							'%s view in the last 30 days',
							'%s views in the last 30 days',
							data.views,
							'advanced-page-visit-counter'
						),
						number.format( data.views )
					) }
				</span>
				{ diff !== null && (
					<span className={ `apvc-panel__change is-${ direction }` }>
						{ percent.format( diff ) }
					</span>
				) }
			</div>
			<Sparkline
				values={ data.daily.views }
				label={ sprintf(
					/* translators: 1: total views, 2: most views in one day. */
					__(
						'Views per day for the last 30 days: %1$s in total, at most %2$s in one day.',
						'advanced-page-visit-counter'
					),
					number.format( data.views ),
					number.format( peak )
				) }
			/>
			{ sources.length > 0 && (
				<>
					<h3 className="apvc-panel__heading">
						{ __(
							'Where visits came from',
							'advanced-page-visit-counter'
						) }
					</h3>
					<ul className="apvc-panel__sources">
						{ sources.map( ( source ) => (
							<li key={ source.key }>
								<span
									className="apvc-panel__bar"
									style={ {
										width: `${
											( source.visits / visits ) * 100
										}%`,
									} }
								/>
								<span>{ source.label }</span>
								<strong>
									{ share.format( source.visits / visits ) }
								</strong>
							</li>
						) ) }
					</ul>
				</>
			) }
			{ config.reportsUrl && (
				<a
					className="apvc-panel__link"
					href={ addQueryArgs( config.reportsUrl, { tab: 'pages' } ) }
				>
					{ __( 'All reports', 'advanced-page-visit-counter' ) }
				</a>
			) }
		</div>
	);
}

registerPlugin( 'apvc-post-stats', {
	render: () => (
		<PluginDocumentSettingPanel
			name="apvc-post-stats"
			title={ __( 'Page visits', 'advanced-page-visit-counter' ) }
			className="apvc-post-stats"
		>
			<PostStats />
		</PluginDocumentSettingPanel>
	),
} );
