<?php
/**
 * Timeline Event frontend markup.
 *
 * Registered with skip_inner_blocks, and builds its output from the inner blocks
 * alone: the saved markup repeats the date as a deactivation fallback, so using
 * $content would print it twice.
 *
 * @package AxiomBlocks
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use AxiomBlocks\Blocks\AllowedHtml;
use AxiomBlocks\Blocks\Icons;

$axiom_blocks_a        = $attributes ?? array();
$axiom_blocks_context  = $block->context ?? array();
$axiom_blocks_layout   = (string) ( $axiom_blocks_context['axiom-blocks/tlLayout'] ?? 'alternate' );
$axiom_blocks_type     = (string) ( $axiom_blocks_context['axiom-blocks/tlMarkerType'] ?? 'dot' );
$axiom_blocks_opposite = 'horizontal' !== $axiom_blocks_layout && 'opposite' === ( $axiom_blocks_context['axiom-blocks/tlDatePosition'] ?? '' );

$axiom_blocks_inner = '';
foreach ( $block->inner_blocks as $axiom_blocks_child ) {
	$axiom_blocks_inner .= $axiom_blocks_child->render();
}

$axiom_blocks_date = trim( (string) ( $axiom_blocks_a['date'] ?? '' ) );
$axiom_blocks_date = '' === $axiom_blocks_date ? '' : '<p class="ab-tl__date">' . wp_kses_post( $axiom_blocks_date ) . '</p>';

$axiom_blocks_image = (string) ( $axiom_blocks_a['markerImageUrl'] ?? '' );
$axiom_blocks_glyph = '';
if ( '' !== $axiom_blocks_image ) {
	$axiom_blocks_glyph = '<img src="' . esc_url( $axiom_blocks_image ) . '" alt="" loading="lazy" decoding="async" />';
} else {
	$axiom_blocks_slug = (string) ( $axiom_blocks_a['markerIcon'] ?? '' );
	if ( '' === $axiom_blocks_slug && 'icon' === $axiom_blocks_type ) {
		$axiom_blocks_slug = (string) ( $axiom_blocks_context['axiom-blocks/tlMarkerIcon'] ?? '' );
		$axiom_blocks_slug = '' === $axiom_blocks_slug ? 'check' : $axiom_blocks_slug;
	}
	if ( '' !== $axiom_blocks_slug ) {
		$axiom_blocks_glyph = wp_kses( Icons::get( $axiom_blocks_slug ), AllowedHtml::svg() );
	}
}

$axiom_blocks_vars = array(
	'markerColor'     => '--ab-tl-i-marker-color',
	'markerBg'        => '--ab-tl-i-marker-bg',
	'cardBg'          => '--ab-tl-i-card-bg',
	'cardBorderColor' => '--ab-tl-i-card-bd-color',
);
$axiom_blocks_styles   = array();
foreach ( $axiom_blocks_vars as $axiom_blocks_key => $axiom_blocks_var ) {
	$axiom_blocks_value = (string) ( $axiom_blocks_a[ $axiom_blocks_key ] ?? '' );
	if ( '' !== $axiom_blocks_value ) {
		$axiom_blocks_styles[] = $axiom_blocks_var . ': ' . $axiom_blocks_value;
	}
}
$axiom_blocks_style = safecss_filter_attr( implode( '; ', $axiom_blocks_styles ) );

$axiom_blocks_classes = array_filter(
	array(
		'ab-tl__item',
		'' !== $axiom_blocks_image ? 'has-image' : '',
		$axiom_blocks_a['className'] ?? '',
	)
);

return sprintf(
	'<li class="%1$s"%2$s><span class="ab-tl__rail" aria-hidden="true"></span><span class="ab-tl__marker" aria-hidden="true">%3$s</span>%4$s<div class="ab-tl__card">%5$s%6$s</div></li>',
	esc_attr( implode( ' ', $axiom_blocks_classes ) ),
	'' !== $axiom_blocks_style ? ' style="' . esc_attr( $axiom_blocks_style ) . '"' : '',
	$axiom_blocks_glyph,
	$axiom_blocks_opposite ? $axiom_blocks_date : '',
	$axiom_blocks_opposite ? '' : $axiom_blocks_date,
	$axiom_blocks_inner
);
