/**
 * Display toggles shared by the post list blocks.
 */
import {
	RangeControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Heading, number of posts and what each row shows.
 *
 * @param {Object}   props
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @return {Element} Controls.
 */
export default function ListControls( { attributes, setAttributes } ) {
	const { heading, number, showRank, showThumbnail, showViews } = attributes;
	return (
		<>
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Heading', 'advanced-page-visit-counter' ) }
				help={ __(
					'Leave empty for no heading.',
					'advanced-page-visit-counter'
				) }
				value={ heading }
				onChange={ ( value ) => setAttributes( { heading: value } ) }
			/>
			<RangeControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Number of posts', 'advanced-page-visit-counter' ) }
				value={ number }
				min={ 1 }
				max={ 20 }
				onChange={ ( value ) => setAttributes( { number: value } ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Show rank', 'advanced-page-visit-counter' ) }
				checked={ showRank }
				onChange={ ( value ) => setAttributes( { showRank: value } ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show featured image',
					'advanced-page-visit-counter'
				) }
				checked={ showThumbnail }
				onChange={ ( value ) =>
					setAttributes( { showThumbnail: value } )
				}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Show views', 'advanced-page-visit-counter' ) }
				checked={ showViews }
				onChange={ ( value ) => setAttributes( { showViews: value } ) }
			/>
		</>
	);
}
