/**
 * Advanced Page Visit Counter admin app.
 *
 * Built with `npm run build` into admin/build/.
 */
import { createRoot, useEffect, useState } from '@wordpress/element';

import Header from './components/header';
import Dashboard from './dashboard';
import Counters from './screens/counters';
import Legacy from './screens/legacy';
import { Campaigns, Realtime, WooCommerce } from './screens/pro';
import Reports from './screens/reports';
import Settings from './screens/settings';
import { isDay, presetRange, PRESETS } from './utils/dates';
import { settings } from './utils/settings';

import './style.scss';

const STORAGE_KEY = 'apvcRange';

/** Range from the URL, then the last one used, then the last 30 days. */
function initialRange() {
	const params = new URLSearchParams( window.location.search );
	let saved = {};
	try {
		saved = JSON.parse( window.localStorage.getItem( STORAGE_KEY ) ) || {};
	} catch ( e ) {
		saved = {};
	}
	const preset = PRESETS.some( ( p ) => p.value === params.get( 'range' ) )
		? params.get( 'range' )
		: saved.preset || '30d';
	const compare = params.has( 'compare' )
		? params.get( 'compare' ) === '1'
		: saved.compare !== false;

	if ( preset === 'custom' ) {
		const start = params.get( 'start' ) || saved.start;
		const end = params.get( 'end' ) || saved.end;
		if ( isDay( start ) && isDay( end ) ) {
			return { preset, start, end, compare };
		}
	}
	const safePreset = preset === 'custom' ? '30d' : preset;
	return { preset: safePreset, ...presetRange( safePreset ), compare };
}

const SCREENS = {
	dashboard: Dashboard,
	reports: Reports,
	realtime: Realtime,
	campaigns: Campaigns,
	woocommerce: WooCommerce,
	counters: Counters,
	settings: Settings,
	legacy: Legacy,
};

/** Date controls per screen: full (with compare), range, or none. */
const CONTROLS = {
	reports: 'range',
	woocommerce: settings.isPremium ? 'range' : 'none',
	realtime: 'none',
	campaigns: 'none',
	counters: 'none',
	settings: 'none',
	legacy: 'none',
};

function App() {
	const [ range, setRange ] = useState( initialRange );

	const onChange = ( changes ) =>
		setRange( ( prev ) => {
			const next = { ...prev, ...changes };
			if ( changes.preset && changes.preset !== 'custom' ) {
				Object.assign( next, presetRange( changes.preset ) );
			}
			if ( next.start > next.end ) {
				next.end = next.start;
			}
			if ( next.end > settings.today ) {
				next.end = settings.today;
			}
			return next;
		} );

	// Keep the range in the URL (shareable, survives reload) and for next time.
	useEffect( () => {
		const url = new URL( window.location.href );
		url.searchParams.set( 'range', range.preset );
		url.searchParams.set( 'compare', range.compare ? '1' : '0' );
		if ( range.preset === 'custom' ) {
			url.searchParams.set( 'start', range.start );
			url.searchParams.set( 'end', range.end );
		} else {
			url.searchParams.delete( 'start' );
			url.searchParams.delete( 'end' );
		}
		window.history.replaceState( null, '', url );
		try {
			window.localStorage.setItem( STORAGE_KEY, JSON.stringify( range ) );
		} catch ( e ) {}
	}, [ range ] );

	const screen = settings.legacy ? 'legacy' : settings.screen;
	const Screen = SCREENS[ screen ] || Dashboard;

	return (
		<div className="apvc-app">
			<Header
				current={ settings.screen }
				range={ range }
				onChange={ onChange }
				controls={ CONTROLS[ screen ] ?? 'full' }
			/>
			<Screen range={ range } />
		</div>
	);
}

const root = document.getElementById( 'apvc-admin-app' );
if ( root ) {
	createRoot( root ).render( <App /> );
}
