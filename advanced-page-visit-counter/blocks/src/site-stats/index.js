/**
 * Site Stats block (B3).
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

const ITEMS = [
	{
		show: 'showViews',
		label: 'viewsLabel',
		name: __( 'Total views', 'advanced-page-visit-counter' ),
	},
	{
		show: 'showVisitors',
		label: 'visitorsLabel',
		name: __( 'Visitors', 'advanced-page-visit-counter' ),
	},
	{
		show: 'showToday',
		label: 'todayLabel',
		name: __( 'Views today', 'advanced-page-visit-counter' ),
	},
];

/**
 * Block settings and preview.
 *
 * @param {Object}   props
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @return {Element} Editor view.
 */
function Edit( { attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Numbers', 'advanced-page-visit-counter' ) }
				>
					{ ITEMS.map( ( item ) => (
						<div
							key={ item.show }
							className="apvc-block-control-group"
						>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ item.name }
								checked={ attributes[ item.show ] }
								onChange={ ( value ) =>
									setAttributes( { [ item.show ]: value } )
								}
							/>
							{ attributes[ item.show ] && (
								<TextControl
									__next40pxDefaultSize
									__nextHasNoMarginBottom
									label={ __(
										'Label',
										'advanced-page-visit-counter'
									) }
									value={ attributes[ item.label ] }
									onChange={ ( value ) =>
										setAttributes( {
											[ item.label ]: value,
										} )
									}
								/>
							) }
						</div>
					) ) }
				</PanelBody>
				<PanelBody
					title={ __( 'Display', 'advanced-page-visit-counter' ) }
				>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Layout', 'advanced-page-visit-counter' ) }
						value={ attributes.layout }
						options={ [
							{
								label: __(
									'In a row',
									'advanced-page-visit-counter'
								),
								value: 'row',
							},
							{
								label: __(
									'Stacked (for sidebars)',
									'advanced-page-visit-counter'
								),
								value: 'stack',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Short numbers (4.1K)',
							'advanced-page-visit-counter'
						) }
						checked={ attributes.shortNumbers }
						onChange={ ( value ) =>
							setAttributes( { shortNumbers: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				empty={ __(
					'Turn on at least one number.',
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
