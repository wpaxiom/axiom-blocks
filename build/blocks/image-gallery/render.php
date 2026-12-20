<?php
/**
 * Image Gallery frontend markup.
 *
 * Every photo is printed, so the gallery works with JavaScript off: the filter
 * bar, "Load more" and the empty message stay hidden until the view script
 * shows them, and a photo opens its full image.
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

$axiom_blocks_a      = $attributes ?? array();
$axiom_blocks_images = is_array( $axiom_blocks_a['images'] ?? null ) ? $axiom_blocks_a['images'] : array();
if ( ! $axiom_blocks_images ) {
	return '';
}

$axiom_blocks_pick = static function ( $value, array $allowed ) {
	return in_array( $value, $allowed, true ) ? $value : $allowed[0];
};

$axiom_blocks_layout   = $axiom_blocks_pick( $axiom_blocks_a['layout'] ?? '', array( 'grid', 'masonry', 'justified' ) );
$axiom_blocks_captions = $axiom_blocks_pick( $axiom_blocks_a['captions'] ?? '', array( 'none', 'below', 'over', 'hover' ) );
$axiom_blocks_click    = $axiom_blocks_pick( $axiom_blocks_a['clickAction'] ?? '', array( 'lightbox', 'link', 'none' ) );
$axiom_blocks_effect   = $axiom_blocks_pick( $axiom_blocks_a['photoEffect'] ?? '', array( 'none', 'zoom-in', 'zoom-out', 'grayscale', 'sepia', 'blur', 'rotate', 'shine', 'slide' ) );
$axiom_blocks_ratio    = (string) ( $axiom_blocks_a['ratio'] ?? '1/1' );
$axiom_blocks_size     = sanitize_key( (string) ( $axiom_blocks_a['imageSize'] ?? 'large' ) );
$axiom_blocks_size     = '' === $axiom_blocks_size ? 'large' : $axiom_blocks_size;
$axiom_blocks_cols     = max( 1, min( 8, (int) ( $axiom_blocks_a['columns'] ?? 3 ) ) );
$axiom_blocks_per      = max( 0, min( 48, (int) ( $axiom_blocks_a['perPage'] ?? 0 ) ) );

$axiom_blocks_ar = 1;
if ( preg_match( '#^(\d+(?:\.\d+)?)/(\d+(?:\.\d+)?)$#', $axiom_blocks_ratio, $axiom_blocks_m ) && (float) $axiom_blocks_m[2] > 0 ) {
	$axiom_blocks_ar = round( (float) $axiom_blocks_m[1] / (float) $axiom_blocks_m[2], 4 );
}

// ── Filters ────────────────────────────────────────────────────────────────
$axiom_blocks_filters = array();
foreach ( (array) ( $axiom_blocks_a['filters'] ?? array() ) as $axiom_blocks_f ) {
	$axiom_blocks_id = sanitize_key( (string) ( $axiom_blocks_f['id'] ?? '' ) );
	if ( '' !== $axiom_blocks_id ) {
		$axiom_blocks_label                       = trim( (string) ( $axiom_blocks_f['label'] ?? '' ) );
		$axiom_blocks_filters[ $axiom_blocks_id ] = '' === $axiom_blocks_label ? $axiom_blocks_id : $axiom_blocks_label;
	}
}
$axiom_blocks_show_filters = ! empty( $axiom_blocks_a['showFilters'] ) && $axiom_blocks_filters;
$axiom_blocks_show_search  = ! empty( $axiom_blocks_a['showSearch'] );
$axiom_blocks_start        = sanitize_key( (string) ( $axiom_blocks_a['startFilter'] ?? '' ) );
$axiom_blocks_start        = $axiom_blocks_show_filters && isset( $axiom_blocks_filters[ $axiom_blocks_start ] ) ? $axiom_blocks_start : '';
$axiom_blocks_show_all     = ! empty( $axiom_blocks_a['showAll'] );
if ( $axiom_blocks_show_filters && ! $axiom_blocks_show_all && '' === $axiom_blocks_start ) {
	$axiom_blocks_start = (string) array_key_first( $axiom_blocks_filters );
}

$axiom_blocks_bar = '';
if ( $axiom_blocks_show_filters || $axiom_blocks_show_search ) {
	$axiom_blocks_bar = '<div class="ab-ig__bar" hidden>';
	if ( $axiom_blocks_show_filters ) {
		$axiom_blocks_bar .= '<div class="ab-ig__filters" role="group" aria-label="' . esc_attr__( 'Filter photos', 'axiom-blocks' ) . '">';
		if ( $axiom_blocks_show_all ) {
			$axiom_blocks_all  = trim( (string) ( $axiom_blocks_a['allText'] ?? '' ) );
			$axiom_blocks_bar .= sprintf(
				'<button type="button" class="ab-ig__filter" data-filter="" aria-pressed="%1$s">%2$s</button>',
				'' === $axiom_blocks_start ? 'true' : 'false',
				esc_html( '' === $axiom_blocks_all ? __( 'All', 'axiom-blocks' ) : $axiom_blocks_all )
			);
		}
		foreach ( $axiom_blocks_filters as $axiom_blocks_id => $axiom_blocks_label ) {
			$axiom_blocks_bar .= sprintf(
				'<button type="button" class="ab-ig__filter" data-filter="%1$s" aria-pressed="%2$s">%3$s</button>',
				esc_attr( $axiom_blocks_id ),
				$axiom_blocks_id === $axiom_blocks_start ? 'true' : 'false',
				esc_html( $axiom_blocks_label )
			);
		}
		$axiom_blocks_bar .= '</div>';
	}
	if ( $axiom_blocks_show_search ) {
		$axiom_blocks_ph   = trim( (string) ( $axiom_blocks_a['searchText'] ?? '' ) );
		$axiom_blocks_ph   = '' === $axiom_blocks_ph ? __( 'Search photos', 'axiom-blocks' ) : $axiom_blocks_ph;
		$axiom_blocks_bar .= '<input type="search" class="ab-ig__search" placeholder="' . esc_attr( $axiom_blocks_ph ) . '" aria-label="' . esc_attr( $axiom_blocks_ph ) . '" />';
	}
	$axiom_blocks_bar .= '</div>';
}

// ── Photos ─────────────────────────────────────────────────────────────────
$axiom_blocks_lower = static function ( string $text ): string {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
};

$axiom_blocks_items = '';
foreach ( $axiom_blocks_images as $axiom_blocks_img ) {
	if ( ! is_array( $axiom_blocks_img ) ) {
		continue;
	}
	$axiom_blocks_pid     = absint( $axiom_blocks_img['id'] ?? 0 );
	$axiom_blocks_is_img  = $axiom_blocks_pid && wp_attachment_is_image( $axiom_blocks_pid );
	$axiom_blocks_url     = esc_url_raw( (string) ( $axiom_blocks_img['url'] ?? '' ) );
	$axiom_blocks_alt     = trim( (string) ( $axiom_blocks_img['alt'] ?? '' ) );
	$axiom_blocks_caption = trim( (string) ( $axiom_blocks_img['caption'] ?? '' ) );
	if ( $axiom_blocks_is_img && '' === $axiom_blocks_alt ) {
		$axiom_blocks_alt = trim( (string) get_post_meta( $axiom_blocks_pid, '_wp_attachment_image_alt', true ) );
	}
	if ( $axiom_blocks_is_img && '' === $axiom_blocks_caption ) {
		$axiom_blocks_caption = trim( (string) wp_get_attachment_caption( $axiom_blocks_pid ) );
	}
	if ( ! $axiom_blocks_is_img && '' === $axiom_blocks_url ) {
		continue;
	}

	$axiom_blocks_focus = (string) ( $axiom_blocks_img['focus'] ?? '' );
	$axiom_blocks_focus = preg_match( '/^\d{1,3}% \d{1,3}%$/', $axiom_blocks_focus ) ? $axiom_blocks_focus : '';

	$axiom_blocks_w = (int) ( $axiom_blocks_img['w'] ?? 0 );
	$axiom_blocks_h = (int) ( $axiom_blocks_img['h'] ?? 0 );
	if ( $axiom_blocks_is_img ) {
		$axiom_blocks_meta  = wp_get_attachment_metadata( $axiom_blocks_pid );
		$axiom_blocks_w     = (int) ( $axiom_blocks_meta['width'] ?? $axiom_blocks_w );
		$axiom_blocks_h     = (int) ( $axiom_blocks_meta['height'] ?? $axiom_blocks_h );
		$axiom_blocks_html  = wp_get_attachment_image(
			$axiom_blocks_pid,
			$axiom_blocks_size,
			false,
			array_filter(
				array(
					'alt'   => $axiom_blocks_alt,
					'class' => 'ab-ig__img',
					'style' => '' === $axiom_blocks_focus ? '' : 'object-position: ' . $axiom_blocks_focus,
				),
				static function ( $value, $key ) {
					return 'alt' === $key || '' !== $value;
				},
				ARRAY_FILTER_USE_BOTH
			)
		);
		$axiom_blocks_full  = (string) wp_get_attachment_image_url( $axiom_blocks_pid, 'full' );
		$axiom_blocks_thumb = (string) wp_get_attachment_image_url( $axiom_blocks_pid, 'thumbnail' );
	} else {
		$axiom_blocks_html  = sprintf(
			'<img class="ab-ig__img" src="%1$s" alt="%2$s" loading="lazy" decoding="async"%3$s />',
			esc_url( $axiom_blocks_url ),
			esc_attr( $axiom_blocks_alt ),
			'' === $axiom_blocks_focus ? '' : ' style="' . esc_attr( 'object-position: ' . $axiom_blocks_focus ) . '"'
		);
		$axiom_blocks_full  = $axiom_blocks_url;
		$axiom_blocks_thumb = $axiom_blocks_url;
	}

	$axiom_blocks_link = trim( (string) ( $axiom_blocks_img['link'] ?? '' ) );
	if ( 'lightbox' === $axiom_blocks_click ) {
		$axiom_blocks_frame = '<a class="ab-ig__link" href="' . esc_url( $axiom_blocks_full ) . '">' . $axiom_blocks_html . '</a>';
	} elseif ( 'link' === $axiom_blocks_click && '' !== $axiom_blocks_link ) {
		$axiom_blocks_frame = '<a class="ab-ig__link" href="' . esc_url( $axiom_blocks_link ) . '">' . $axiom_blocks_html . '</a>';
	} else {
		$axiom_blocks_frame = '<span class="ab-ig__link">' . $axiom_blocks_html . '</span>';
	}

	$axiom_blocks_tags = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $axiom_blocks_img['filters'] ?? array() ) ), array_keys( $axiom_blocks_filters ) ) );

	$axiom_blocks_vars = array();
	if ( 'grid' === $axiom_blocks_layout ) {
		$axiom_blocks_vars[] = '--c: ' . max( 1, min( 4, (int) ( $axiom_blocks_img['cols'] ?? 1 ) ) );
		$axiom_blocks_vars[] = '--r: ' . max( 1, min( 4, (int) ( $axiom_blocks_img['rows'] ?? 1 ) ) );
	}
	if ( $axiom_blocks_w > 0 && $axiom_blocks_h > 0 ) {
		$axiom_blocks_vars[] = '--w: ' . round( $axiom_blocks_w / $axiom_blocks_h, 3 );
	}

	$axiom_blocks_plain  = wp_strip_all_tags( $axiom_blocks_caption );
	$axiom_blocks_items .= sprintf(
		'<figure class="ab-ig__item" data-f="%1$s" data-s="%2$s" data-caption="%3$s" data-thumb="%4$s" style="%5$s">%6$s%7$s</figure>',
		esc_attr( implode( ' ', $axiom_blocks_tags ) ),
		esc_attr( $axiom_blocks_lower( $axiom_blocks_alt . ' ' . $axiom_blocks_plain ) ),
		esc_attr( $axiom_blocks_plain ),
		esc_url( $axiom_blocks_thumb ),
		esc_attr( implode( '; ', $axiom_blocks_vars ) ),
		$axiom_blocks_frame,
		'none' !== $axiom_blocks_captions && '' !== $axiom_blocks_caption ? '<figcaption class="ab-ig__caption">' . wp_kses_post( $axiom_blocks_caption ) . '</figcaption>' : ''
	);
}

if ( '' === $axiom_blocks_items ) {
	return '';
}

// ── Wrapper ────────────────────────────────────────────────────────────────
$axiom_blocks_classes = array(
	'ab-ig',
	'ab-ig--' . $axiom_blocks_layout,
	'ab-ig--caption-' . $axiom_blocks_captions,
	'ab-ig--fx-' . $axiom_blocks_effect,
);
if ( 'grid' === $axiom_blocks_layout && 'auto' === $axiom_blocks_ratio ) {
	$axiom_blocks_classes[] = 'ab-ig--ratio-auto';
}

$axiom_blocks_styles   = StyleVars::declarations( 'image-gallery', $axiom_blocks_a );
$axiom_blocks_styles[] = '--ab-ig-cols: ' . $axiom_blocks_cols;
$axiom_blocks_styles[] = '--ab-ig-ar: ' . $axiom_blocks_ar;
$axiom_blocks_justify  = array(
	'left'   => 'flex-start',
	'center' => 'center',
	'right'  => 'flex-end',
);
$axiom_blocks_align    = (string) ( $axiom_blocks_a['filterAlign'] ?? '' );
if ( isset( $axiom_blocks_justify[ $axiom_blocks_align ] ) ) {
	$axiom_blocks_styles[] = '--ab-ig-filter-align: ' . $axiom_blocks_justify[ $axiom_blocks_align ];
}

$axiom_blocks_config = array(
	'per'      => $axiom_blocks_per,
	'more'     => 'scroll' === ( $axiom_blocks_a['moreMode'] ?? '' ) ? 'scroll' : 'button',
	'lightbox' => 'lightbox' === $axiom_blocks_click,
	'caption'  => ! empty( $axiom_blocks_a['lightboxCaption'] ),
	'counter'  => ! empty( $axiom_blocks_a['lightboxCounter'] ),
	'thumbs'   => ! empty( $axiom_blocks_a['lightboxThumbs'] ),
	'start'    => $axiom_blocks_start,
	'i18n'     => array(
		'close'  => __( 'Close', 'axiom-blocks' ),
		'prev'   => __( 'Previous photo', 'axiom-blocks' ),
		'next'   => __( 'Next photo', 'axiom-blocks' ),
		'dialog' => __( 'Photo viewer', 'axiom-blocks' ),
		/* translators: 1: photo number, 2: number of photos. */
		'of'     => __( '%1$d of %2$d', 'axiom-blocks' ),
		/* translators: %d: number of photos shown. */
		'shown'  => __( '%d photos shown', 'axiom-blocks' ),
		'one'    => __( '1 photo shown', 'axiom-blocks' ),
	),
);

$axiom_blocks_more = trim( (string) ( $axiom_blocks_a['moreText'] ?? '' ) );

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
	'<div %1$sclass="%2$s" style="%3$s" data-ab-ig="%4$s">%5$s<div class="ab-ig__grid">%6$s</div><p class="ab-ig__empty" hidden>%7$s</p><button type="button" class="ab-ig__more" hidden>%8$s</button><p class="screen-reader-text ab-ig__status" aria-live="polite"></p></div>',
	! empty( $axiom_blocks_supports['id'] ) ? 'id="' . esc_attr( $axiom_blocks_supports['id'] ) . '" ' : '',
	esc_attr( implode( ' ', array_filter( $axiom_blocks_classes ) ) ),
	esc_attr( $axiom_blocks_style ),
	esc_attr( (string) wp_json_encode( $axiom_blocks_config ) ),
	$axiom_blocks_bar,
	$axiom_blocks_items,
	esc_html__( 'No photos found.', 'axiom-blocks' ),
	esc_html( '' === $axiom_blocks_more ? __( 'Load more', 'axiom-blocks' ) : $axiom_blocks_more )
);
