import {
	CheckboxControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { PRESETS, rangeLabel } from '../utils/dates';
import { settings } from '../utils/settings';

/**
 * Title, screen menu and the date range controls.
 *
 * @param {Object}   props
 * @param {string}   props.current  Id of the current screen.
 * @param {Object}   props.range    { preset, start, end, compare }.
 * @param {Function} props.onChange Called with the changed keys.
 * @param {string}   props.controls Which date controls to show: full, range or none.
 */
export default function Header( {
	current,
	range,
	onChange,
	controls = 'full',
} ) {
	return (
		<header className="apvc-header">
			<div className="apvc-header__inner">
				<div className="apvc-header__top">
					<div className="apvc-header__title">
						<h1>
							{ settings.logoUrl ? (
								<img
									className="apvc-header__logo"
									src={ settings.logoUrl }
									width="212"
									height="44"
									alt={ __(
										'Advanced Page Visit Counter',
										'advanced-page-visit-counter'
									) }
								/>
							) : (
								__(
									'Advanced Page Visit Counter',
									'advanced-page-visit-counter'
								)
							) }
						</h1>
					</div>
					{ controls !== 'none' && (
						<div className="apvc-header__controls">
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Date range',
									'advanced-page-visit-counter'
								) }
								hideLabelFromVision
								value={ range.preset }
								options={ PRESETS }
								onChange={ ( preset ) =>
									onChange( { preset } )
								}
							/>
							{ range.preset === 'custom' ? (
								<div className="apvc-header__custom">
									<TextControl
										__nextHasNoMarginBottom
										__next40pxDefaultSize
										type="date"
										label={ __(
											'From',
											'advanced-page-visit-counter'
										) }
										value={ range.start }
										max={ range.end }
										onChange={ ( start ) =>
											start && onChange( { start } )
										}
									/>
									<TextControl
										__nextHasNoMarginBottom
										__next40pxDefaultSize
										type="date"
										label={ __(
											'To',
											'advanced-page-visit-counter'
										) }
										value={ range.end }
										min={ range.start }
										max={ settings.today }
										onChange={ ( end ) =>
											end && onChange( { end } )
										}
									/>
								</div>
							) : (
								<span className="apvc-header__range">
									{ rangeLabel( range.start, range.end ) }
								</span>
							) }
							{ controls === 'full' && (
								<CheckboxControl
									__nextHasNoMarginBottom
									label={ __(
										'Compare with previous period',
										'advanced-page-visit-counter'
									) }
									checked={ range.compare }
									onChange={ ( compare ) =>
										onChange( { compare } )
									}
								/>
							) }
						</div>
					) }
				</div>
				<nav
					className="apvc-nav"
					aria-label={ __(
						'Visit Counter',
						'advanced-page-visit-counter'
					) }
				>
					{ settings.nav.map( ( item ) => (
						<a
							key={ item.id }
							href={ item.url }
							className={
								'apvc-nav__item' +
								( item.id === current ? ' is-current' : '' )
							}
							aria-current={
								item.id === current ? 'page' : undefined
							}
						>
							{ item.label }
							{ item.pro && ! settings.isPremium && (
								<span className="apvc-badge">
									{ __(
										'Pro',
										'advanced-page-visit-counter'
									) }
								</span>
							) }
						</a>
					) ) }
				</nav>
			</div>
		</header>
	);
}
