/**
 * Settings printed by APVC_Admin_App::enqueue().
 */
const defaults = {
	namespace: 'apvc/v1',
	logoUrl: '',
	locale: 'en-US',
	today: new Date().toISOString().slice( 0, 10 ),
	weekStartsOn: 1,
	nav: [],
	isPremium: false,
	geoMissing: false,
	screen: 'dashboard',
	upgradeUrl: '',
	legacy: null,
	homeUrl: '/',
	reportsUrl: '',
	settingsUrl: '',
	countersUrl: '',
};

export const settings = { ...defaults, ...( window.apvcAdmin || {} ) };
