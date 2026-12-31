<?php
/**
 * Site Stats block: whole-site numbers.
 *
 * @package Advanced_Page_Visit_Counter
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$apvc_counts = APVC_Blocks::site_counts();
$apvc_short  = ! empty( $attributes['shortNumbers'] );
$apvc_items  = array(
	'views'    => array( 'showViews', 'viewsLabel' ),
	'visitors' => array( 'showVisitors', 'visitorsLabel' ),
	'today'    => array( 'showToday', 'todayLabel' ),
);

$apvc_html = '';
foreach ( $apvc_items as $apvc_key => $apvc_item ) {
	if ( empty( $attributes[ $apvc_item[0] ] ) ) {
		continue;
	}
	$apvc_html .= sprintf(
		'<div class="apvc-site-stats__item apvc-site-stats__item--%1$s"><dt class="apvc-site-stats__label">%2$s</dt><dd class="apvc-site-stats__value">%3$s</dd></div>',
		esc_attr( $apvc_key ),
		esc_html( $attributes[ $apvc_item[1] ] ?? '' ),
		esc_html( APVC_Blocks::format( $apvc_counts[ $apvc_key ], $apvc_short ) )
	);
}

if ( '' === $apvc_html ) {
	return;
}

$apvc_layout = ( 'stack' === ( $attributes['layout'] ?? 'row' ) ) ? 'stack' : 'row';

printf(
	'<div %1$s><dl class="apvc-site-stats__list">%2$s</dl></div>',
	APVC_Blocks::wrapper_attributes( array( 'class' => 'apvc-site-stats apvc-site-stats--' . $apvc_layout ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes() or esc_attr().
	wp_kses( $apvc_html, APVC_Blocks::allowed_html() )
);
