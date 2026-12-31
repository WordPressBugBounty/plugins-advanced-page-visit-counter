<?php
/**
 * Popular Posts block: the most viewed posts.
 *
 * @package Advanced_Page_Visit_Counter
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$apvc_rows = APVC_Blocks::popular(
	array(
		'number'    => $attributes['number'] ?? 5,
		'period'    => $attributes['period'] ?? 30,
		'post_type' => $attributes['postType'] ?? 'post',
		'category'  => $attributes['category'] ?? 0,
		'skip_post' => empty( $attributes['excludeCurrent'] ) ? 0 : APVC_Blocks::context_post_id( $block ),
	)
);

if ( ! $apvc_rows && ! APVC_Blocks::is_editor_preview() ) {
	return;
}

$apvc_html = APVC_Blocks::post_list(
	$apvc_rows,
	$attributes,
	'apvc-popular-posts',
	function ( $row ) use ( $attributes ) {
		return sprintf(
			'%1$s %2$s',
			APVC_Blocks::format( $row['views'], ! empty( $attributes['shortNumbers'] ) ),
			APVC_Blocks::views_label( $attributes['label'] ?? '', $row['views'] )
		);
	},
	__( 'No views in this period yet.', 'advanced-page-visit-counter' )
);

echo $apvc_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts and wp_kses() in APVC_Blocks::post_list().
