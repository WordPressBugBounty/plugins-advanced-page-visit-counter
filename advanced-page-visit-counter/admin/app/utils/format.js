import { settings } from './settings';

const integer = new Intl.NumberFormat( settings.locale );
const decimal = new Intl.NumberFormat( settings.locale, {
	minimumFractionDigits: 2,
	maximumFractionDigits: 2,
} );
const percent = new Intl.NumberFormat( settings.locale, {
	style: 'percent',
	maximumFractionDigits: 1,
	signDisplay: 'exceptZero',
} );
const share = new Intl.NumberFormat( settings.locale, {
	style: 'percent',
	maximumFractionDigits: 0,
} );

export const formatNumber = ( value ) => integer.format( value || 0 );
export const formatDecimal = ( value ) => decimal.format( value || 0 );
export const formatShare = ( value ) => share.format( value || 0 );

/**
 * Change from the previous value, or null when there is nothing to compare.
 *
 * @param {number} current  This period.
 * @param {number} previous Previous period.
 * @return {{text: string, direction: string}|null} Change.
 */
export const change = ( current, previous ) => {
	if ( previous === undefined || previous === null ) {
		return null;
	}
	if ( ! previous ) {
		return current ? { text: '—', direction: 'new' } : null;
	}
	const ratio = ( current - previous ) / previous;
	let direction = 'flat';
	if ( ratio > 0.0005 ) {
		direction = 'up';
	} else if ( ratio < -0.0005 ) {
		direction = 'down';
	}
	return { text: percent.format( ratio ), direction };
};
