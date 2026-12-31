import apiFetch from '@wordpress/api-fetch';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { addQueryArgs } from '@wordpress/url';

import { settings } from './settings';

/**
 * Call a route of the plugin's REST namespace.
 *
 * @param {string} route          Route under apvc/v1/, e.g. "settings".
 * @param {Object} options        Request options.
 * @param {string} options.method HTTP method.
 * @param {Object} options.data   Body.
 * @param {Object} options.query  Query arguments.
 * @return {Promise<Object>} Response body.
 */
export function request( route, { method = 'GET', data, query } = {} ) {
	return apiFetch( {
		path: addQueryArgs( `/${ settings.namespace }/${ route }`, query ),
		method,
		data,
	} );
}

/**
 * Fetch a GET route. Refetches when the route or query changes, ignores
 * answers to queries that are no longer current, and can be reloaded.
 *
 * @param {string|null} route Route under apvc/v1/, or null to wait.
 * @param {Object}      query Query arguments.
 * @return {{data: Object|null, error: string, loading: boolean, reload: Function}} State.
 */
export function useApi( route, query = {} ) {
	const [ state, setState ] = useState( {
		data: null,
		error: '',
		loading: true,
	} );
	const [ tick, setTick ] = useState( 0 );
	const key = JSON.stringify( query );

	useEffect( () => {
		if ( ! route ) {
			return;
		}
		let current = true;
		setState( ( prev ) => ( { ...prev, loading: true, error: '' } ) );
		request( route, { query } )
			.then( ( data ) => {
				if ( current ) {
					setState( { data, error: '', loading: false } );
				}
			} )
			.catch( ( err ) => {
				if ( current ) {
					setState( {
						data: null,
						error: err?.message || String( err ),
						loading: false,
					} );
				}
			} );
		return () => {
			current = false;
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ route, key, tick ] );

	const reload = useCallback( () => setTick( ( t ) => t + 1 ), [] );
	return { ...state, reload };
}

/**
 * Fetch one stats route (apvc/v1/stats/…).
 *
 * @param {string} route Route under apvc/v1/stats/.
 * @param {Object} query Query arguments.
 * @return {{data: Object|null, error: string, loading: boolean}} State.
 */
export default function useStats( route, query ) {
	return useApi( `stats/${ route }`, query );
}
