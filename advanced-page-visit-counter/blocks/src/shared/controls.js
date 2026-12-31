/**
 * Controls shared by the blocks' settings panels.
 */
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Post type picker: the public post types, plus "Any".
 *
 * @param {Object}   props
 * @param {string}   props.value    Post type slug, '' for any.
 * @param {Function} props.onChange Called with the new slug.
 * @return {Element} Control.
 */
export function PostTypeControl( { value, onChange } ) {
	const types = useSelect(
		( select ) => select( coreStore ).getPostTypes( { per_page: -1 } ),
		[]
	);
	const options = [
		{ label: __( 'Any', 'advanced-page-visit-counter' ), value: '' },
	].concat(
		( types || [] )
			.filter( ( type ) => type.viewable && type.slug !== 'attachment' )
			.map( ( type ) => ( { label: type.name, value: type.slug } ) )
	);
	return (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ __( 'Post type', 'advanced-page-visit-counter' ) }
			value={ value }
			options={ options }
			onChange={ onChange }
		/>
	);
}

/**
 * Category picker, for posts.
 *
 * @param {Object}   props
 * @param {number}   props.value    Category ID, 0 for all.
 * @param {Function} props.onChange Called with the new ID.
 * @return {Element} Control.
 */
export function CategoryControl( { value, onChange } ) {
	const terms = useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', 'category', {
				per_page: 100,
				hide_empty: true,
			} ),
		[]
	);
	const options = [
		{
			label: __( 'All categories', 'advanced-page-visit-counter' ),
			value: 0,
		},
	].concat(
		( terms || [] ).map( ( term ) => ( {
			label: term.name,
			value: term.id,
		} ) )
	);
	return (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ __( 'Category', 'advanced-page-visit-counter' ) }
			value={ value }
			options={ options }
			onChange={ ( next ) => onChange( Number( next ) ) }
		/>
	);
}

/**
 * Period picker.
 *
 * @param {Object}   props
 * @param {number}   props.value    Days, 0 for all time.
 * @param {Function} props.onChange Called with the new number of days.
 * @param {boolean}  props.allTime  Offer "All time".
 * @return {Element} Control.
 */
export function PeriodControl( { value, onChange, allTime = true } ) {
	const options = [
		{ label: __( 'Today', 'advanced-page-visit-counter' ), value: 1 },
		{ label: __( 'Last 7 days', 'advanced-page-visit-counter' ), value: 7 },
		{
			label: __( 'Last 30 days', 'advanced-page-visit-counter' ),
			value: 30,
		},
		{
			label: __( 'Last 90 days', 'advanced-page-visit-counter' ),
			value: 90,
		},
		{
			label: __( 'Last 12 months', 'advanced-page-visit-counter' ),
			value: 365,
		},
	];
	if ( allTime ) {
		options.push( {
			label: __( 'All time', 'advanced-page-visit-counter' ),
			value: 0,
		} );
	}
	return (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ __( 'Period', 'advanced-page-visit-counter' ) }
			value={ value }
			options={ options }
			onChange={ ( next ) => onChange( Number( next ) ) }
		/>
	);
}
