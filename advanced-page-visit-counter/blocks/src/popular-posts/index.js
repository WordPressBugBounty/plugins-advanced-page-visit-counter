/**
 * Popular Posts block (B2).
 */
import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import {
	CategoryControl,
	PeriodControl,
	PostTypeControl,
} from '../shared/controls';
import ListControls from '../shared/list-controls';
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
	const {
		period,
		postType,
		category,
		excludeCurrent,
		shortNumbers,
		label,
		showViews,
	} = attributes;
	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Posts', 'advanced-page-visit-counter' ) }
				>
					<PeriodControl
						value={ period }
						onChange={ ( value ) =>
							setAttributes( { period: value } )
						}
					/>
					<PostTypeControl
						value={ postType }
						onChange={ ( value ) =>
							setAttributes( { postType: value, category: 0 } )
						}
					/>
					{ postType === 'post' && (
						<CategoryControl
							value={ category }
							onChange={ ( value ) =>
								setAttributes( { category: value } )
							}
						/>
					) }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Leave out the post being read',
							'advanced-page-visit-counter'
						) }
						checked={ excludeCurrent }
						onChange={ ( value ) =>
							setAttributes( { excludeCurrent: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Display', 'advanced-page-visit-counter' ) }
				>
					<ListControls
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					{ showViews && (
						<>
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Label after the views',
									'advanced-page-visit-counter'
								) }
								value={ label }
								onChange={ ( value ) =>
									setAttributes( { label: value } )
								}
							/>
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
						</>
					) }
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				context={ context }
				empty={ __(
					'No views in this period yet.',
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
