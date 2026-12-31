import { Button, Notice, Spinner } from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { formatNumber } from '../utils/format';
import { settings } from '../utils/settings';

/**
 * A plain card with a heading.
 *
 * @param {Object} props
 * @param {string} props.title       Heading.
 * @param {string} props.description Optional line under the heading.
 * @param {Object} props.actions     Optional elements on the right of the head.
 * @param {Object} props.children    Body.
 * @param {string} props.className   Extra class.
 */
export function Panel( { title, description, actions, children, className } ) {
	return (
		<section className={ `apvc-card ${ className || '' }` }>
			{ ( title || actions ) && (
				<div className="apvc-card__head">
					<div>
						{ title && <h2>{ title }</h2> }
						{ description && (
							<p className="apvc-card__desc">{ description }</p>
						) }
					</div>
					{ actions && (
						<div className="apvc-card__actions">{ actions }</div>
					) }
				</div>
			) }
			{ children }
		</section>
	);
}

/**
 * Loading, error or children for a useApi() state.
 *
 * @param {Object} props
 * @param {Object} props.state    useApi() state.
 * @param {Object} props.children Body once data is there.
 */
export function Loaded( { state, children } ) {
	if ( state.error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ state.error }
			</Notice>
		);
	}
	if ( ! state.data ) {
		return (
			<div className="apvc-card__loading">
				<Spinner />
			</div>
		);
	}
	return children;
}

/**
 * Previous/next paging with the row range.
 *
 * @param {Object}   props
 * @param {number}   props.page     Current page, from 1.
 * @param {number}   props.perPage  Rows per page.
 * @param {number}   props.total    All rows.
 * @param {Function} props.onChange Called with the new page.
 */
export function Pagination( { page, perPage, total, onChange } ) {
	if ( total <= perPage ) {
		return null;
	}
	const pages = Math.ceil( total / perPage );
	const first = ( page - 1 ) * perPage + 1;
	const last = Math.min( total, page * perPage );
	return (
		<nav
			className="apvc-pagination"
			aria-label={ __( 'Pages', 'advanced-page-visit-counter' ) }
		>
			<span className="apvc-pagination__count">
				{ sprintf(
					/* translators: 1: first row, 2: last row, 3: all rows. */
					__( '%1$s–%2$s of %3$s', 'advanced-page-visit-counter' ),
					formatNumber( first ),
					formatNumber( last ),
					formatNumber( total )
				) }
			</span>
			<Button
				variant="secondary"
				size="compact"
				disabled={ page <= 1 }
				onClick={ () => onChange( page - 1 ) }
			>
				{ __( 'Previous', 'advanced-page-visit-counter' ) }
			</Button>
			<Button
				variant="secondary"
				size="compact"
				disabled={ page >= pages }
				onClick={ () => onChange( page + 1 ) }
			>
				{ __( 'Next', 'advanced-page-visit-counter' ) }
			</Button>
		</nav>
	);
}

/**
 * Read-only text with a Copy button.
 *
 * @param {Object} props
 * @param {string} props.value Text to copy.
 * @param {string} props.label Accessible label.
 */
export function CopyField( { value, label } ) {
	const [ copied, setCopied ] = useState( false );
	const ref = useCopyToClipboard( value, () => setCopied( true ) );
	useEffect( () => {
		if ( ! copied ) {
			return;
		}
		const timer = setTimeout( () => setCopied( false ), 2000 );
		return () => clearTimeout( timer );
	}, [ copied ] );
	return (
		<div className="apvc-copy">
			<code aria-label={ label }>{ value }</code>
			<Button ref={ ref } variant="secondary" size="compact">
				{ copied
					? __( 'Copied', 'advanced-page-visit-counter' )
					: __( 'Copy', 'advanced-page-visit-counter' ) }
			</Button>
		</div>
	);
}

/**
 * What a Pro screen does, for sites without Pro.
 *
 * @param {Object}   props
 * @param {string}   props.title    Feature name.
 * @param {string}   props.intro    One line on what it is for.
 * @param {string[]} props.features What it shows.
 */
export function ProPanel( { title, intro, features } ) {
	return (
		<main className="apvc-main">
			<Panel className="apvc-pro">
				<span className="apvc-badge">
					{ __( 'Pro', 'advanced-page-visit-counter' ) }
				</span>
				<h2>{ title }</h2>
				<p>{ intro }</p>
				<ul>
					{ features.map( ( feature ) => (
						<li key={ feature }>{ feature }</li>
					) ) }
				</ul>
				{ settings.upgradeUrl && (
					<p>
						<Button variant="primary" href={ settings.upgradeUrl }>
							{ __(
								'See Pro plans',
								'advanced-page-visit-counter'
							) }
						</Button>
					</p>
				) }
			</Panel>
		</main>
	);
}

/**
 * A URL parameter kept in sync with state (replaceState, no reload).
 *
 * @param {string} name     Parameter.
 * @param {string} fallback Value when missing.
 * @return {[string, Function]} Value and setter.
 */
export function useUrlParam( name, fallback = '' ) {
	const [ value, setValue ] = useState(
		() =>
			new URLSearchParams( window.location.search ).get( name ) ||
			fallback
	);
	const update = ( next ) => {
		setValue( next );
		const url = new URL( window.location.href );
		if ( next && next !== fallback ) {
			url.searchParams.set( name, next );
		} else {
			url.searchParams.delete( name );
		}
		window.history.replaceState( null, '', url );
	};
	return [ value, update ];
}

/**
 * Ask before a change that is hard to undo.
 *
 * @param {string} message Question.
 * @return {boolean} Whether the user agreed.
 */
export function confirmAction( message ) {
	// eslint-disable-next-line no-alert
	return window.confirm( message );
}
