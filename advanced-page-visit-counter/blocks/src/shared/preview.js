/**
 * The block's server-rendered preview inside the editor.
 */
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder, Spinner } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Shown while the preview loads, so the block keeps its place.
 *
 * @return {Element} Spinner.
 */
function Loading() {
	return (
		<div className="apvc-block-loading">
			<Spinner />
		</div>
	);
}

/**
 * Server-side preview wrapped in the block's own editor props.
 *
 * The server leaves out its own wrapper for this request (see
 * APVC_Blocks::wrapper_attributes), so colours and spacing come from here.
 *
 * @param {Object} props
 * @param {string} props.name       Block name.
 * @param {Object} props.attributes Block attributes.
 * @param {Object} props.context    Block context (postId in a Query Loop).
 * @param {string} props.empty      Text when there is nothing to show.
 * @return {Element} Preview.
 */
export default function Preview( { name, attributes, context = {}, empty } ) {
	const blockProps = useBlockProps();
	const { className, style, ...rest } = attributes;
	const query = {};
	if ( Number.isInteger( context.postId ) ) {
		query.post_id = context.postId;
	}
	return (
		<div { ...blockProps }>
			<ServerSideRender
				block={ name }
				attributes={ rest }
				urlQueryArgs={ query }
				skipBlockSupportAttributes
				LoadingResponsePlaceholder={ Loading }
				EmptyResponsePlaceholder={ () => (
					<Placeholder instructions={ empty } />
				) }
			/>
		</div>
	);
}
