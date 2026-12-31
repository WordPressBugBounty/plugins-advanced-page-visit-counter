/**
 * View Counter block (B1).
 */
import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import Preview from '../shared/preview';
import metadata from './block.json';
import './style.scss';

/**
 * Block settings and preview.
 *
 * @param {Object}   props
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @param {Object}   props.context       Context.
 * @return {Element} Editor view.
 */
function Edit( { attributes, setAttributes, context } ) {
	const { show, label, todayLabel, shortNumbers, showIcon, countCurrent } =
		attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Settings', 'advanced-page-visit-counter' ) }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Show', 'advanced-page-visit-counter' ) }
						value={ show }
						options={ [
							{
								label: __(
									'Total and today',
									'advanced-page-visit-counter'
								),
								value: 'both',
							},
							{
								label: __(
									'Total only',
									'advanced-page-visit-counter'
								),
								value: 'total',
							},
							{
								label: __(
									'Today only',
									'advanced-page-visit-counter'
								),
								value: 'today',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { show: value } )
						}
					/>
					{ show !== 'today' && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Label after the total',
								'advanced-page-visit-counter'
							) }
							value={ label }
							onChange={ ( value ) =>
								setAttributes( { label: value } )
							}
						/>
					) }
					{ show !== 'total' && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Label after today',
								'advanced-page-visit-counter'
							) }
							value={ todayLabel }
							onChange={ ( value ) =>
								setAttributes( { todayLabel: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Short numbers (4.1K)',
							'advanced-page-visit-counter'
						) }
						checked={ shortNumbers }
						onChange={ ( value ) =>
							setAttributes( { shortNumbers: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show icon',
							'advanced-page-visit-counter'
						) }
						checked={ showIcon }
						onChange={ ( value ) =>
							setAttributes( { showIcon: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Count this view before showing',
							'advanced-page-visit-counter'
						) }
						help={ __(
							'Views are recorded after the page loads. Turn this on to include the visit in progress.',
							'advanced-page-visit-counter'
						) }
						checked={ countCurrent }
						onChange={ ( value ) =>
							setAttributes( { countCurrent: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				context={ context }
				empty={ __(
					'Shows the views of the post it is on.',
					'advanced-page-visit-counter'
				) }
			/>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
