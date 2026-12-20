<?php
/**
 * Frontend Assets
 *
 * @package AxiomBlocks\Frontend
 * @since 1.0.0
 */

namespace AxiomBlocks\Frontend;

use AxiomBlocks\Admin\Settings;
use AxiomBlocks\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend Assets Class
 *
 * Handles frontend asset enqueueing.
 */
class Assets {

	/**
	 * Initialize
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Enqueue frontend assets
	 *
	 * @return void
	 */
	public static function enqueue(): void {

		if ( ! Settings::is_assets_conditional() || self::has_axiom_blocks_block() ) {
			wp_enqueue_style( 'axiom-blocks-style' );
		}

		if ( self::needs_rest_api() ) {
			wp_register_script( 'axiom-blocks-api', false, array(), Plugin::VERSION, true );
			wp_localize_script(
				'axiom-blocks-api',
				'axiomBlocksApi',
				array(
					'root'  => esc_url_raw( rest_url() ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
				)
			);
			wp_enqueue_script( 'axiom-blocks-api' );
		}
	}

	/**
	 * Check if current page has axiom-blocks blocks
	 *
	 * @return bool
	 */
	private static function has_axiom_blocks_block(): bool {
		return has_block( 'axiom-blocks/advanced-section' )
			|| has_block( 'axiom-blocks/device-visibility' )
			|| has_block( 'axiom-blocks/countdown-timer' )
			|| has_block( 'axiom-blocks/copy-to-clipboard' )
			|| has_block( 'axiom-blocks/star-rating' )
			|| has_block( 'axiom-blocks/reading-progress-bar' )
			|| has_block( 'axiom-blocks/shape-divider' )
			|| has_block( 'axiom-blocks/tabs' )
			|| has_block( 'axiom-blocks/before-after-slider' )
			|| has_block( 'axiom-blocks/pricing-table' )
			|| has_block( 'axiom-blocks/button-group' )
			|| has_block( 'axiom-blocks/advanced-button' )
			|| has_block( 'axiom-blocks/advanced-heading' )
			|| has_block( 'axiom-blocks/icon' )
			|| has_block( 'axiom-blocks/icon-list' )
			|| has_block( 'axiom-blocks/accordion' )
			|| has_block( 'axiom-blocks/notice' )
			|| has_block( 'axiom-blocks/counter-group' )
			|| has_block( 'axiom-blocks/testimonials' )
			|| has_block( 'axiom-blocks/info-box' )
			|| has_block( 'axiom-blocks/content-slider' )
			|| has_block( 'axiom-blocks/table-of-contents' )
			|| has_block( 'axiom-blocks/trust-badges' )
			|| has_block( 'axiom-blocks/free-shipping-progress' )
			|| has_block( 'axiom-blocks/post-grid' )
			|| has_block( 'axiom-blocks/post-filter' )
			|| has_block( 'axiom-blocks/css-grid' )
			|| has_block( 'axiom-blocks/contact-form' )
			|| has_block( 'axiom-blocks/social-share' )
			|| has_block( 'axiom-blocks/cta' )
			|| has_block( 'axiom-blocks/team' )
			|| has_block( 'axiom-blocks/timeline' )
			|| has_block( 'axiom-blocks/image-gallery' )
			|| has_block( 'axiom-blocks/form-styler' );
	}

	/**
	 * Pages that need the REST API global (window.axiomBlocksApi).
	 * Add new API-consuming blocks to this list as they're built.
	 *
	 * @return bool
	 */
	private static function needs_rest_api(): bool {
		return has_block( 'axiom-blocks/free-shipping-progress' )
			|| has_block( 'axiom-blocks/post-pagination' )
			|| has_block( 'axiom-blocks/post-filter' );
	}
}
