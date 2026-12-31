/**
 * Date ranges as Y-m-d strings in the site's time zone.
 * "today" comes from PHP (wp_date), so ranges follow the site, not the browser.
 */
import { __ } from '@wordpress/i18n';

import { settings } from './settings';

const pad = ( n ) => String( n ).padStart( 2, '0' );

/**
 * Parse Y-m-d as a calendar date (UTC midnight, so no DST shifts).
 *
 * @param {string} day Y-m-d.
 * @return {Date} Date.
 */
export const parseDay = ( day ) => {
	const [ y, m, d ] = day.split( '-' ).map( Number );
	return new Date( Date.UTC( y, m - 1, d ) );
};

export const formatDay = ( date ) =>
	`${ date.getUTCFullYear() }-${ pad( date.getUTCMonth() + 1 ) }-${ pad(
		date.getUTCDate()
	) }`;

export const addDays = ( day, days ) => {
	const date = parseDay( day );
	date.setUTCDate( date.getUTCDate() + days );
	return formatDay( date );
};

export const isDay = ( value ) =>
	typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test( value );

export const PRESETS = [
	{ value: '7d', label: __( 'Last 7 days', 'advanced-page-visit-counter' ) },
	{
		value: '30d',
		label: __( 'Last 30 days', 'advanced-page-visit-counter' ),
	},
	{
		value: '90d',
		label: __( 'Last 90 days', 'advanced-page-visit-counter' ),
	},
	{
		value: '12m',
		label: __( 'Last 12 months', 'advanced-page-visit-counter' ),
	},
	{
		value: 'month',
		label: __( 'This month', 'advanced-page-visit-counter' ),
	},
	{
		value: 'last-month',
		label: __( 'Last month', 'advanced-page-visit-counter' ),
	},
	{
		value: 'custom',
		label: __( 'Custom range', 'advanced-page-visit-counter' ),
	},
];

/**
 * The start and end day for a preset.
 *
 * @param {string} preset Preset value.
 * @return {{start: string, end: string}} Range.
 */
export const presetRange = ( preset ) => {
	const today = settings.today;
	switch ( preset ) {
		case '7d':
			return { start: addDays( today, -6 ), end: today };
		case '90d':
			return { start: addDays( today, -89 ), end: today };
		case '12m':
			return { start: addDays( today, -364 ), end: today };
		case 'month':
			return { start: today.slice( 0, 8 ) + '01', end: today };
		case 'last-month': {
			const date = parseDay( today );
			const first = new Date(
				Date.UTC( date.getUTCFullYear(), date.getUTCMonth() - 1, 1 )
			);
			const last = new Date(
				Date.UTC( date.getUTCFullYear(), date.getUTCMonth(), 0 )
			);
			return { start: formatDay( first ), end: formatDay( last ) };
		}
		default:
			return { start: addDays( today, -29 ), end: today };
	}
};

/**
 * "26 Nov – 25 Dec 2026" in the user's locale.
 *
 * @param {string} start First day, Y-m-d.
 * @param {string} end   Last day, Y-m-d.
 * @return {string} Label.
 */
export const rangeLabel = ( start, end ) => {
	const opts = { day: 'numeric', month: 'short', timeZone: 'UTC' };
	const withYear = { ...opts, year: 'numeric' };
	const fmt = ( day, o ) =>
		new Intl.DateTimeFormat( settings.locale, o ).format( parseDay( day ) );
	const sameYear = start.slice( 0, 4 ) === end.slice( 0, 4 );
	return `${ fmt( start, sameYear ? opts : withYear ) } – ${ fmt(
		end,
		withYear
	) }`;
};

/**
 * Short axis label for one day.
 *
 * @param {string} day Y-m-d.
 * @return {string} Label.
 */
export const dayLabel = ( day ) =>
	new Intl.DateTimeFormat( settings.locale, {
		day: 'numeric',
		month: 'short',
		timeZone: 'UTC',
	} ).format( parseDay( day ) );
