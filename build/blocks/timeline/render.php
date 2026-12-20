<?php
/**
 * Timeline frontend wrapper.
 *
 * Returns its markup: Registry passes a render_callback that returns this file, so
 * block.json must not declare a `render` file.
 *
 * @package AxiomBlocks
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use AxiomBlocks\Blocks\Spacing;
use AxiomBlocks\Blocks\StyleVars;

if ( '' === trim( (string) $content ) ) {
	return '';
}

$axiom_blocks_a          = $attributes ?? array();
$axiom_blocks_layout     = (string) ( $axiom_blocks_a['layout'] ?? 'alternate' );
$axiom_blocks_horizontal = 'horizontal' === $axiom_blocks_layout;
$axiom_blocks_lift       = min( 24, max( 0, (int) ( $axiom_blocks_a['hoverLift'] ?? 0 ) ) );

$axiom_blocks_classes = array(
	'ab-tl',
	'ab-tl--' . sanitize_html_class( $axiom_blocks_layout ),
	'ab-tl--m-' . sanitize_html_class( (string) ( $axiom_blocks_a['markerType'] ?? 'dot' ) ),
);
if ( ! $axiom_blocks_horizontal ) {
	$axiom_blocks_classes[] = 'ab-tl--marker-' . sanitize_html_class( (string) ( $axiom_blocks_a['markerAlign'] ?? 'top' ) );
	if ( 'opposite' === ( $axiom_blocks_a['datePosition'] ?? '' ) ) {
		$axiom_blocks_classes[] = 'ab-tl--date-opposite';
	}
	if ( ! empty( $axiom_blocks_a['lineFill'] ) ) {
		$axiom_blocks_classes[] = 'ab-tl--fill';
	}
}
if ( 'alternate' === $axiom_blocks_layout || $axiom_blocks_horizontal ) {
	$axiom_blocks_classes[] = 'ab-tl--stack-' . sanitize_html_class( (string) ( $axiom_blocks_a['stackAt'] ?? 'tablet' ) );
}
if ( $axiom_blocks_a['cardArrow'] ?? true ) {
	$axiom_blocks_classes[] = 'ab-tl--arrow';
}

$axiom_blocks_styles = StyleVars::declarations( 'timeline', $axiom_blocks_a );
if ( $axiom_blocks_lift ) {
	$axiom_blocks_classes[] = 'has-hover-lift';
	$axiom_blocks_styles[]  = '--ab-tl-lift: -' . $axiom_blocks_lift . 'px';
}

$axiom_blocks_supports  = WP_Block_Supports::get_instance()->apply_block_supports();
$axiom_blocks_classes[] = $axiom_blocks_a['className'] ?? '';
$axiom_blocks_classes[] = $axiom_blocks_supports['class'] ?? '';
$axiom_blocks_style     = safecss_filter_attr(
	implode(
		';',
		array_filter(
			array(
				rtrim( trim( $axiom_blocks_supports['style'] ?? '' ), ';' ),
				Spacing::merge( implode( '; ', $axiom_blocks_styles ), $axiom_blocks_a ),
			)
		)
	)
);

return sprintf(
	'<ol %1$sclass="%2$s" style="%3$s"%4$s>%5$s</ol>',
	! empty( $axiom_blocks_supports['id'] ) ? 'id="' . esc_attr( $axiom_blocks_supports['id'] ) . '" ' : '',
	esc_attr( implode( ' ', array_filter( $axiom_blocks_classes ) ) ),
	esc_attr( $axiom_blocks_style ),
	$axiom_blocks_horizontal ? ' tabindex="0"' : '',
	$content
);
