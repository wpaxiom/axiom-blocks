<?php
/**
 * CTA Content frontend wrapper.
 *
 * @package AxiomBlocks
 * @var array  $attributes
 * @var string $content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( '' === trim( (string) $content ) ) {
	return '';
}

$axiom_blocks_supports = WP_Block_Supports::get_instance()->apply_block_supports();
$axiom_blocks_classes  = array_filter(
	array( 'ab-cta__content', $attributes['className'] ?? '', $axiom_blocks_supports['class'] ?? '' )
);

return sprintf(
	'<div class="%1$s">%2$s</div>',
	esc_attr( implode( ' ', $axiom_blocks_classes ) ),
	$content
);
