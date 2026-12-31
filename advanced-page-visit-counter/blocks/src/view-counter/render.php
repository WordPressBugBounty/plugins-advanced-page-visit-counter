<?php
/**
 * View Counter block: this post's views.
 *
 * @package Advanced_Page_Visit_Counter
 *
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$apvc_post_id = APVC_Blocks::context_post_id( $block );
if ( $apvc_post_id ) {
	$apvc_counts = APVC_Blocks::post_counts( $apvc_post_id );
} elseif ( APVC_Blocks::is_editor_preview() ) {
	// A template in the Site Editor has no post yet: show sample numbers.
	$apvc_counts = array(
		'total' => 4128,
		'today' => 36,
	);
} else {
	return;
}

// Tracking runs after the page loads; optionally include the view in progress.
if ( ! empty( $attributes['countCurrent'] ) && ! APVC_Blocks::is_editor_preview() ) {
	++$apvc_counts['total'];
	++$apvc_counts['today'];
}

$apvc_show  = in_array( $attributes['show'] ?? 'both', array( 'both', 'total', 'today' ), true ) ? $attributes['show'] : 'both';
$apvc_short = ! empty( $attributes['shortNumbers'] );
$apvc_parts = array();

if ( 'today' !== $apvc_show ) {
	$apvc_parts[] = sprintf(
		'<span class="apvc-view-counter__total"><strong>%1$s</strong> %2$s</span>',
		esc_html( APVC_Blocks::format( $apvc_counts['total'], $apvc_short ) ),
		esc_html( APVC_Blocks::views_label( $attributes['label'] ?? '', $apvc_counts['total'] ) )
	);
}
if ( 'total' !== $apvc_show ) {
	$apvc_parts[] = sprintf(
		'<span class="apvc-view-counter__today"><strong>%1$s</strong> %2$s</span>',
		esc_html( APVC_Blocks::format( $apvc_counts['today'], $apvc_short ) ),
		esc_html( $attributes['todayLabel'] ?? '' )
	);
}

$apvc_html = ( empty( $attributes['showIcon'] ) ? '' : APVC_Blocks::icon() ) . implode( '<span class="apvc-view-counter__sep" aria-hidden="true">·</span>', $apvc_parts );

printf(
	'<div %1$s>%2$s</div>',
	APVC_Blocks::wrapper_attributes( array( 'class' => 'apvc-view-counter' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes() or esc_attr().
	wp_kses( $apvc_html, APVC_Blocks::allowed_html() )
);
