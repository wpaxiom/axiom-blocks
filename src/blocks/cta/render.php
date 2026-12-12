<?php
/**
 * Call to Action frontend wrapper.
 *
 * Returns its markup: Registry passes a render_callback that returns this file, so
 * block.json must not declare a `render` file.
 *
 * @package AxiomBlocks
 * @var array  $attributes
 * @var string $content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use AxiomBlocks\Blocks\Background;
use AxiomBlocks\Blocks\Spacing;

if ( '' === trim( (string) $content ) ) {
	return '';
}

$axiom_blocks_a = $attributes ?? array();

$axiom_blocks_pick = static function ( string $key, array $allowed ) use ( $axiom_blocks_a ): string {
	$value = (string) ( $axiom_blocks_a[ $key ] ?? '' );
	return in_array( $value, $allowed, true ) ? $value : $allowed[0];
};

// ── Classes ────────────────────────────────────────────────────────────────
$axiom_blocks_split   = 'split' === $axiom_blocks_pick( 'arrangement', array( 'centered', 'split' ) );
$axiom_blocks_classes = array(
	'ab-cta',
	$axiom_blocks_split ? 'ab-cta--split' : 'ab-cta--centered',
	'ab-cta--valign-' . $axiom_blocks_pick( 'verticalAlign', array( 'center', 'start', 'end' ) ),
);
if ( $axiom_blocks_split ) {
	$axiom_blocks_classes[] = 'ab-cta--stack-' . $axiom_blocks_pick( 'stackAt', array( 'tablet', 'mobile', 'never' ) );
	if ( 'start' === $axiom_blocks_pick( 'actionsSide', array( 'end', 'start' ) ) ) {
		$axiom_blocks_classes[] = 'ab-cta--actions-start';
	}
	if ( 'actions-first' === $axiom_blocks_pick( 'stackedOrder', array( 'content-first', 'actions-first' ) ) ) {
		$axiom_blocks_classes[] = 'ab-cta--actions-first';
	}
}

// ── Styles (mirrors getCtaVars() in index.js) ──────────────────────────────
$axiom_blocks_style_parts = array();
foreach ( array(
	'--ab-cta-bs'         => 'borderStyle',
	'--ab-cta-bc'         => 'borderColor',
	'--ab-cta-bc-h'       => 'borderColorHover',
	'--ab-cta-bw-top'     => 'borderTopWidth',
	'--ab-cta-bw-right'   => 'borderRightWidth',
	'--ab-cta-bw-bottom'  => 'borderBottomWidth',
	'--ab-cta-bw-left'    => 'borderLeftWidth',
	'--ab-cta-radius-tl'  => 'radiusTopLeft',
	'--ab-cta-radius-tr'  => 'radiusTopRight',
	'--ab-cta-radius-br'  => 'radiusBottomRight',
	'--ab-cta-radius-bl'  => 'radiusBottomLeft',
	'--ab-cta-shadow'     => 'boxShadow',
	'--ab-cta-shadow-h'   => 'boxShadowHover',
	'--ab-cta-gap'        => 'gap',
	'--ab-cta-content-mw' => 'contentMaxWidth',
	'width'               => 'boxWidth',
	'max-width'           => 'boxMaxWidth',
	'min-height'          => 'boxMinHeight',
) as $axiom_blocks_prop => $axiom_blocks_key ) {
	if ( '' !== (string) ( $axiom_blocks_a[ $axiom_blocks_key ] ?? '' ) ) {
		$axiom_blocks_style_parts[] = $axiom_blocks_prop . ': ' . $axiom_blocks_a[ $axiom_blocks_key ];
	}
}

foreach ( array(
	array( 'box', 'bgColor', '--ab-cta-bg', 'ab-cta' ),
	array( 'boxHover', 'bgColorHover', '--ab-cta-bg-h', 'ab-cta-h' ),
) as list( $axiom_blocks_prefix, $axiom_blocks_color_key, $axiom_blocks_var, $axiom_blocks_layer ) ) {
	$axiom_blocks_bg = Background::value( $axiom_blocks_a, $axiom_blocks_prefix, $axiom_blocks_color_key );
	if ( '' !== $axiom_blocks_bg ) {
		$axiom_blocks_style_parts[] = $axiom_blocks_var . ': ' . $axiom_blocks_bg;
	}
	$axiom_blocks_style_parts = array_merge(
		$axiom_blocks_style_parts,
		Background::layer_vars( $axiom_blocks_a, $axiom_blocks_prefix, $axiom_blocks_layer )
	);
}

$axiom_blocks_align_map = array(
	'left'   => 'flex-start',
	'center' => 'center',
	'right'  => 'flex-end',
);
$axiom_blocks_align     = (string) ( $axiom_blocks_a['contentAlign'] ?? '' );
if ( isset( $axiom_blocks_align_map[ $axiom_blocks_align ] ) ) {
	$axiom_blocks_style_parts[] = '--ab-cta-content-align: ' . $axiom_blocks_align;
	$axiom_blocks_style_parts[] = '--ab-cta-content-self: ' . $axiom_blocks_align_map[ $axiom_blocks_align ];
}

$axiom_blocks_lift = min( 40, max( 0, (int) ( $axiom_blocks_a['hoverLift'] ?? 0 ) ) );
if ( $axiom_blocks_lift ) {
	$axiom_blocks_classes[]     = 'has-hover-lift';
	$axiom_blocks_style_parts[] = '--ab-cta-lift: -' . $axiom_blocks_lift . 'px';
}

// ── Whole-box link ─────────────────────────────────────────────────────────
$axiom_blocks_link = '';
$axiom_blocks_url  = esc_url( trim( (string) ( $axiom_blocks_a['linkUrl'] ?? '' ) ) );
if ( '' !== $axiom_blocks_url ) {
	$axiom_blocks_classes[] = 'is-linked';

	$axiom_blocks_label = trim( (string) ( $axiom_blocks_a['linkLabel'] ?? '' ) );
	if ( '' === $axiom_blocks_label && preg_match( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $content, $axiom_blocks_match ) ) {
		$axiom_blocks_label = trim( html_entity_decode( wp_strip_all_tags( $axiom_blocks_match[2] ), ENT_QUOTES, 'UTF-8' ) );
	}
	if ( '' === $axiom_blocks_label ) {
		$axiom_blocks_label = __( 'Learn more', 'axiom-blocks' );
	}

	$axiom_blocks_rel = array();
	if ( ! empty( $axiom_blocks_a['linkNewTab'] ) ) {
		$axiom_blocks_rel[] = 'noopener';
	}
	if ( ! empty( $axiom_blocks_a['linkNofollow'] ) ) {
		$axiom_blocks_rel[] = 'nofollow';
	}
	if ( ! empty( $axiom_blocks_a['linkSponsored'] ) ) {
		$axiom_blocks_rel[] = 'sponsored';
	}

	$axiom_blocks_link = sprintf(
		'<a class="ab-cta__link" href="%1$s" aria-label="%2$s"%3$s%4$s></a>',
		$axiom_blocks_url,
		esc_attr( $axiom_blocks_label ),
		! empty( $axiom_blocks_a['linkNewTab'] ) ? ' target="_blank"' : '',
		$axiom_blocks_rel ? ' rel="' . esc_attr( implode( ' ', $axiom_blocks_rel ) ) . '"' : ''
	);
}

// ── Wrapper ────────────────────────────────────────────────────────────────
$axiom_blocks_supports  = WP_Block_Supports::get_instance()->apply_block_supports();
$axiom_blocks_classes[] = $axiom_blocks_a['className'] ?? '';
$axiom_blocks_classes[] = $axiom_blocks_supports['class'] ?? '';
$axiom_blocks_style     = safecss_filter_attr(
	implode(
		';',
		array_filter(
			array(
				rtrim( trim( $axiom_blocks_supports['style'] ?? '' ), ';' ),
				Spacing::merge( implode( '; ', $axiom_blocks_style_parts ), $axiom_blocks_a ),
			)
		)
	)
);

return sprintf(
	'<div %1$sclass="%2$s"%3$s>%4$s%5$s</div>',
	! empty( $axiom_blocks_supports['id'] ) ? 'id="' . esc_attr( $axiom_blocks_supports['id'] ) . '" ' : '',
	esc_attr( implode( ' ', array_filter( $axiom_blocks_classes ) ) ),
	'' !== $axiom_blocks_style ? ' style="' . esc_attr( $axiom_blocks_style ) . '"' : '',
	$axiom_blocks_link,
	$content
);
