<?php
/**
 * Form Styler frontend markup: the chosen form inside a styled wrapper.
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

use AxiomBlocks\Blocks\FormStyler;
use AxiomBlocks\Blocks\Spacing;
use AxiomBlocks\Blocks\StyleVars;

$axiom_blocks_a      = $attributes ?? array();
$axiom_blocks_plugin = (string) ( $axiom_blocks_a['plugin'] ?? '' );
if ( ! isset( FormStyler::plugins()[ $axiom_blocks_plugin ] ) ) {
	return '';
}

$axiom_blocks_form = FormStyler::render( $axiom_blocks_plugin, (int) ( $axiom_blocks_a['formId'] ?? 0 ), ! empty( $axiom_blocks_a['showTitle'] ) );
if ( '' === trim( $axiom_blocks_form ) ) {
	return '';
}

$axiom_blocks_instance = 'ab-fs-' . substr( md5( (string) wp_json_encode( $axiom_blocks_a ) ), 0, 10 );
$axiom_blocks_css      = FormStyler::css( $axiom_blocks_a, $axiom_blocks_plugin, '.ab-fs.' . $axiom_blocks_instance );

$axiom_blocks_classes = array( 'ab-fs', 'ab-fs--' . $axiom_blocks_plugin, $axiom_blocks_instance );
if ( ! empty( $axiom_blocks_a['hideLabels'] ) ) {
	$axiom_blocks_classes[] = 'ab-fs--hide-labels';
}
if ( ! empty( $axiom_blocks_a['hidePlaceholders'] ) ) {
	$axiom_blocks_classes[] = 'ab-fs--hide-placeholders';
}
if ( 'full' === ( $axiom_blocks_a['fieldWidth'] ?? '' ) ) {
	$axiom_blocks_classes[] = 'ab-fs--field-full';
}
if ( 'full' === ( $axiom_blocks_a['buttonWidth'] ?? '' ) ) {
	$axiom_blocks_classes[] = 'ab-fs--button-full';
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
				Spacing::merge( implode( '; ', StyleVars::declarations( 'form-styler', $axiom_blocks_a ) ), $axiom_blocks_a ),
			)
		)
	)
);

return sprintf(
	'<div %1$sclass="%2$s"%3$s>%4$s%5$s</div>',
	! empty( $axiom_blocks_supports['id'] ) ? 'id="' . esc_attr( $axiom_blocks_supports['id'] ) . '" ' : '',
	esc_attr( implode( ' ', array_filter( $axiom_blocks_classes ) ) ),
	'' !== $axiom_blocks_style ? ' style="' . esc_attr( $axiom_blocks_style ) . '"' : '',
	'' !== $axiom_blocks_css ? '<style>' . wp_strip_all_tags( $axiom_blocks_css ) . '</style>' : '',
	$axiom_blocks_form
);
