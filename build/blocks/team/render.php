<?php
/**
 * Team Members frontend wrapper.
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

use AxiomBlocks\Blocks\ProfileLinks;
use AxiomBlocks\Blocks\Spacing;
use AxiomBlocks\Blocks\StyleVars;

if ( '' === trim( (string) $content ) ) {
	return '';
}

$axiom_blocks_a      = $attributes ?? array();
$axiom_blocks_layout = (string) ( $axiom_blocks_a['cardLayout'] ?? 'top' );
$axiom_blocks_cols   = max( 1, min( 6, (int) ( $axiom_blocks_a['columns'] ?? 3 ) ) );

$axiom_blocks_classes = array(
	'ab-team',
	'ab-team--' . sanitize_html_class( $axiom_blocks_layout ),
	'ab-team--fx-' . sanitize_html_class( (string) ( $axiom_blocks_a['photoEffect'] ?? 'none' ) ),
);
if ( 'side' === $axiom_blocks_layout ) {
	$axiom_blocks_classes[] = 'ab-team--stack-' . sanitize_html_class( (string) ( $axiom_blocks_a['stackAt'] ?? 'tablet' ) );
	if ( 'end' === ( $axiom_blocks_a['photoSide'] ?? '' ) ) {
		$axiom_blocks_classes[] = 'ab-team--photo-end';
	}
}
if ( 'overlay' === $axiom_blocks_layout && ! empty( $axiom_blocks_a['overlayReveal'] ) ) {
	$axiom_blocks_classes[] = 'ab-team--reveal';
}
if ( 'brand' === ( $axiom_blocks_a['linkColors'] ?? '' ) ) {
	$axiom_blocks_classes[] = 'ab-team--brand';
}

$axiom_blocks_styles   = StyleVars::declarations( 'team', $axiom_blocks_a );
$axiom_blocks_styles[] = '--ab-team-cols: ' . $axiom_blocks_cols;
$axiom_blocks_styles[] = '--ab-team-cols-t: ' . min( 2, $axiom_blocks_cols );
$axiom_blocks_styles[] = '--ab-team-ratio: ' . ( $axiom_blocks_a['photoRatio'] ?? '1/1' );

$axiom_blocks_items = array(
	'left'   => 'flex-start',
	'center' => 'center',
	'right'  => 'flex-end',
);
$axiom_blocks_align = (string) ( $axiom_blocks_a['cardAlign'] ?? '' );
if ( isset( $axiom_blocks_items[ $axiom_blocks_align ] ) ) {
	$axiom_blocks_styles[] = '--ab-team-card-align: ' . $axiom_blocks_align;
	$axiom_blocks_styles[] = '--ab-team-card-items: ' . $axiom_blocks_items[ $axiom_blocks_align ];
}

$axiom_blocks_lift = min( 24, max( 0, (int) ( $axiom_blocks_a['hoverLift'] ?? 0 ) ) );
if ( $axiom_blocks_lift ) {
	$axiom_blocks_classes[] = 'has-hover-lift';
	$axiom_blocks_styles[]  = '--ab-team-lift: -' . $axiom_blocks_lift . 'px';
}

// ── Person schema ──────────────────────────────────────────────────────────
if ( ! empty( $axiom_blocks_a['personSchema'] ) ) {
	$axiom_blocks_people = array();
	foreach ( $block->inner_blocks as $axiom_blocks_member ) {
		$axiom_blocks_m    = $axiom_blocks_member->attributes;
		$axiom_blocks_name = trim( wp_strip_all_tags( (string) ( $axiom_blocks_m['name'] ?? '' ) ) );
		if ( '' === $axiom_blocks_name ) {
			continue;
		}
		$axiom_blocks_person = array(
			'@type'    => 'Person',
			'name'     => $axiom_blocks_name,
			'jobTitle' => trim( wp_strip_all_tags( (string) ( $axiom_blocks_m['role'] ?? '' ) ) ),
			'image'    => esc_url_raw( (string) ( $axiom_blocks_m['photoUrl'] ?? '' ) ),
		);
		foreach ( ProfileLinks::resolve( $axiom_blocks_m['links'] ?? array() ) as $axiom_blocks_link ) {
			if ( 0 === strpos( $axiom_blocks_link['url'], 'mailto:' ) ) {
				$axiom_blocks_person['email'] = $axiom_blocks_link['text'];
			} elseif ( 0 === strpos( $axiom_blocks_link['url'], 'tel:' ) ) {
				$axiom_blocks_person['telephone'] = $axiom_blocks_link['text'];
			} else {
				$axiom_blocks_person['sameAs'][] = $axiom_blocks_link['url'];
			}
		}
		$axiom_blocks_people[] = array_filter( $axiom_blocks_person );
	}
	if ( $axiom_blocks_people ) {
		// Printed at page level so it survives inside wrapper blocks that filter their content.
		add_action(
			'wp_footer',
			static function () use ( $axiom_blocks_people ) {
				wp_print_inline_script_tag(
					(string) wp_json_encode(
						array(
							'@context' => 'https://schema.org',
							'@graph'   => $axiom_blocks_people,
						)
					),
					array( 'type' => 'application/ld+json' )
				);
			}
		);
	}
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
				Spacing::merge( implode( '; ', $axiom_blocks_styles ), $axiom_blocks_a ),
			)
		)
	)
);

return sprintf(
	'<div %1$sclass="%2$s" style="%3$s">%4$s</div>',
	! empty( $axiom_blocks_supports['id'] ) ? 'id="' . esc_attr( $axiom_blocks_supports['id'] ) . '" ' : '',
	esc_attr( implode( ' ', array_filter( $axiom_blocks_classes ) ) ),
	esc_attr( $axiom_blocks_style ),
	$content
);
