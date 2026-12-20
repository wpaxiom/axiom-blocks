<?php
/**
 * Block Registry
 *
 * @package AxiomBlocks\Blocks
 * @since 1.0.0
 */

namespace AxiomBlocks\Blocks;

use AxiomBlocks\Admin\Settings;
use AxiomBlocks\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block Registry Class
 *
 * Handles registration of all blocks.
 */
class Registry {

	/**
	 * Register all blocks
	 *
	 * @return void
	 */
	public static function register(): void {
		self::register_scripts();
		self::register_advanced_section();
		self::register_device_visibility();
		self::register_countdown_timer();
		self::register_copy_to_clipboard();
		self::register_star_rating();
		self::register_reading_progress_bar();
		self::register_shape_divider();
		self::register_tabs();
		self::register_tab_panel();
		self::register_before_after_slider();
		self::register_pricing_table();
		self::register_pricing_plan();
		self::register_button_group();
		self::register_advanced_button();
		self::register_advanced_heading();
		self::register_icon();
		self::register_icon_list();
		self::register_accordion();
		self::register_accordion_item();
		self::register_notice();
		self::register_counter_group();
		self::register_counter();
		self::register_testimonials();
		self::register_testimonial();
		self::register_info_box();
		self::register_content_slider();
		self::register_slide();
		self::register_table_of_contents();
		self::register_trust_badges();
		self::register_free_shipping_progress();
		self::register_post_grid();
		self::register_post_card();
		self::register_post_title();
		self::register_post_excerpt();
		self::register_post_image();
		self::register_post_terms();
		self::register_post_meta();
		self::register_post_read_more();
		self::register_post_pagination();
		self::register_post_no_results();
		self::register_post_filter();
		self::register_post_filter_search();
		self::register_post_filter_taxonomy();
		self::register_post_filter_sort();
		self::register_post_filter_reset();
		self::register_css_grid();
		self::register_grid_item();
		self::register_contact_form();
		self::register_social_share();
		self::register_cta();
		self::register_team();
		self::register_timeline();
		self::register_image_gallery();
		self::register_form_styler();

		// Handle frontend rendering of disabled blocks.
		add_filter( 'render_block', array( self::class, 'render_disabled_block_frontend' ), 10, 2 );
	}

	/**
	 * Register block scripts
	 *
	 * @return void
	 */
	private static function register_scripts(): void {
		$editor_js  = AXIOM_BLOCKS_PLUGIN_DIR . 'build/index.js';
		$editor_css = AXIOM_BLOCKS_PLUGIN_DIR . 'build/index.css';
		$style_css  = AXIOM_BLOCKS_PLUGIN_DIR . 'build/style-index.css';

		wp_register_script(
			'axiom-blocks-editor',
			AXIOM_BLOCKS_PLUGIN_URL . 'build/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n' ),
			file_exists( $editor_js ) ? (string) filemtime( $editor_js ) : Plugin::VERSION,
			true
		);

		wp_register_style(
			'axiom-blocks-editor-style',
			AXIOM_BLOCKS_PLUGIN_URL . 'build/index.css',
			array(),
			file_exists( $editor_css ) ? (string) filemtime( $editor_css ) : Plugin::VERSION
		);

		wp_register_style(
			'axiom-blocks-style',
			AXIOM_BLOCKS_PLUGIN_URL . 'build/style-index.css',
			array(),
			file_exists( $style_css ) ? (string) filemtime( $style_css ) : Plugin::VERSION
		);
	}

	/**
	 * Register Advanced Section Block
	 *
	 * Uses an explicit render_callback that RETURNS the markup rather than block.json's
	 * `render` file, which WordPress requires inside an output buffer. Returning is the
	 * core render_callback model and is what lets the wrapper pass its inner blocks'
	 * already escaped output through untouched. See the block's render.php header.
	 *
	 * @return void
	 */
	private static function register_advanced_section(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/advanced-section',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- $attributes and $content ARE used: the required file reads them from this scope. PHPCS cannot see through require.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/advanced-section/render.php';
				},
			)
		);
	}

	/**
	 * Register Device Visibility Block
	 *
	 * @return void
	 */
	private static function register_device_visibility(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/device-visibility' );
	}

	/**
	 * Register Countdown Timer Block
	 *
	 * @return void
	 */
	private static function register_countdown_timer(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/countdown-timer' );
	}

	/**
	 * Register Copy to Clipboard Block
	 *
	 * @return void
	 */
	private static function register_copy_to_clipboard(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/copy-to-clipboard' );
	}

	/**
	 * Register Star Rating Block
	 *
	 * @return void
	 */
	private static function register_star_rating(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/star-rating' );
	}

	/**
	 * Register Reading Progress Bar Block
	 *
	 * @return void
	 */
	private static function register_reading_progress_bar(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/reading-progress-bar' );
	}

	/**
	 * Register Shape Divider Block
	 *
	 * @return void
	 */
	private static function register_shape_divider(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/shape-divider' );
	}

	/**
	 * Register Tabs Block
	 *
	 * @return void
	 */
	private static function register_tabs(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/tabs' );
	}

	/**
	 * Register Tab Panel Block (child of Tabs)
	 *
	 * @return void
	 */
	private static function register_tab_panel(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/tabs/tab-panel' );
	}

	/**
	 * Register Before/After Slider Block
	 *
	 * @return void
	 */
	private static function register_before_after_slider(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/before-after-slider' );
	}

	/**
	 * Register Pricing Table Block
	 *
	 * @return void
	 */
	private static function register_pricing_table(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/pricing-table' );
	}

	/**
	 * Register Pricing Plan Block (child of Pricing Table)
	 *
	 * @return void
	 */
	private static function register_pricing_plan(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/pricing-table/pricing-plan' );
	}

	/**
	 * Register Button Group Block (parent of Advanced Button)
	 *
	 * @return void
	 */
	private static function register_button_group(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/button-group',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- $attributes and $content ARE used: the required file reads them from this scope. PHPCS cannot see through require.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/button-group/render.php';
				},
			)
		);
	}

	/**
	 * Register Advanced Button Block
	 *
	 * @return void
	 */
	private static function register_advanced_button(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/advanced-button' );
	}

	/**
	 * Register Advanced Heading Block
	 *
	 * @return void
	 */
	private static function register_advanced_heading(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/advanced-heading' );
	}

	/**
	 * Register Icon Block
	 *
	 * @return void
	 */
	private static function register_icon(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/icon' );
	}

	/**
	 * Register Icon List Block
	 *
	 * @return void
	 */
	private static function register_icon_list(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/icon-list' );
	}

	/**
	 * Register Accordion Block
	 *
	 * @return void
	 */
	private static function register_accordion(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/accordion' );
	}

	/**
	 * Register Accordion Item Block (child of Accordion)
	 *
	 * @return void
	 */
	private static function register_accordion_item(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/accordion/accordion-item' );
	}

	/**
	 * Register Notice / Alert Block
	 *
	 * @return void
	 */
	private static function register_notice(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/notice' );
	}

	/**
	 * Register Counter Block (parent group)
	 *
	 * @return void
	 */
	private static function register_counter_group(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/counter-group' );
	}

	/**
	 * Register Counter Item Block (child of Counter)
	 *
	 * @return void
	 */
	private static function register_counter(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/counter-group/counter' );
	}

	/**
	 * Register Testimonials Block (parent group)
	 *
	 * @return void
	 */
	private static function register_testimonials(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/testimonials' );
	}

	/**
	 * Register Testimonial Item Block (child of Testimonials)
	 *
	 * @return void
	 */
	private static function register_testimonial(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/testimonials/testimonial' );
	}

	/**
	 * Register Info Box Block
	 *
	 * @return void
	 */
	private static function register_info_box(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/info-box' );
	}

	/**
	 * Register Content Slider Block (parent)
	 *
	 * @return void
	 */
	private static function register_content_slider(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/content-slider' );
	}

	/**
	 * Register Slide Block (child of Content Slider)
	 *
	 * @return void
	 */
	private static function register_slide(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/content-slider/slide' );
	}

	/**
	 * Register Table of Contents Block
	 *
	 * @return void
	 */
	private static function register_table_of_contents(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/table-of-contents' );
	}

	/**
	 * Register Trust Badges Block
	 *
	 * @return void
	 */
	private static function register_trust_badges(): void {
		if ( ! Settings::is_woocommerce_enabled() ) {
			return;
		}
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/trust-badges' );
	}

	/**
	 * Register Free Shipping Progress Block
	 *
	 * @return void
	 */
	private static function register_free_shipping_progress(): void {
		if ( ! Settings::is_woocommerce_enabled() ) {
			return;
		}
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/free-shipping-progress' );
	}

	/**
	 * Register Post Grid Block
	 *
	 * @return void
	 */
	private static function register_post_grid(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid' );
	}

	/**
	 * Register Post Card Block (item template of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_card(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-card' );
	}

	/**
	 * Register Post Title Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_title(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-title' );
	}

	/**
	 * Register Post Excerpt Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_excerpt(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-excerpt' );
	}

	/**
	 * Register Post Image Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_image(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-image' );
	}

	/**
	 * Register Post Terms Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_terms(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-terms' );
	}

	/**
	 * Register Post Meta Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_meta(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-meta' );
	}

	/**
	 * Register Post Read More Block (per-item block of Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_read_more(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-read-more' );
	}

	/**
	 * Register Post Pagination Block (sibling of the loop in Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_pagination(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-pagination' );
	}

	/**
	 * Register No Results Block (sibling of the loop in Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_no_results(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-grid/post-no-results' );
	}

	/**
	 * Register Post Filter Block (parent bar that targets a Post Grid)
	 *
	 * @return void
	 */
	private static function register_post_filter(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-filter' );
	}

	/**
	 * Register Post Filter Search Field Block (child of Post Filter)
	 *
	 * @return void
	 */
	private static function register_post_filter_search(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-filter/post-filter-search' );
	}

	/**
	 * Register Post Filter Taxonomy Field Block (child of Post Filter)
	 *
	 * @return void
	 */
	private static function register_post_filter_taxonomy(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-filter/post-filter-taxonomy' );
	}

	/**
	 * Register Post Filter Sort Field Block (child of Post Filter)
	 *
	 * @return void
	 */
	private static function register_post_filter_sort(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-filter/post-filter-sort' );
	}

	/**
	 * Register Post Filter Reset Field Block (child of Post Filter)
	 *
	 * @return void
	 */
	private static function register_post_filter_reset(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/post-filter/post-filter-reset' );
	}

	/**
	 * Register CSS Grid Block.
	 *
	 * @return void
	 */
	private static function register_css_grid(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/css-grid',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/css-grid/render.php';
				},
			)
		);
	}

	/**
	 * Register Grid Item child Block.
	 *
	 * @return void
	 */
	private static function register_grid_item(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/css-grid/grid-item',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/css-grid/grid-item/render.php';
				},
			)
		);
	}

	/**
	 * Register the Contact Form family: the form plus its field, group and
	 * submit child blocks. The form's dashboard toggle gates them all (children
	 * are not in the enabled map, and render nothing without their form).
	 *
	 * @return void
	 */
	private static function register_contact_form(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/contact-form' );
		foreach ( array( 'text', 'email', 'phone', 'textarea', 'select', 'choices', 'consent', 'date', 'hidden', 'group', 'submit' ) as $child ) {
			register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/contact-form/contact-form-' . $child );
		}
	}

	/**
	 * Register the Social Share block.
	 *
	 * @return void
	 */
	private static function register_social_share(): void {
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/social-share' );
	}

	/**
	 * Register the Call to Action block and its content child. The parent's
	 * dashboard toggle gates both.
	 *
	 * @return void
	 */
	private static function register_cta(): void {
		foreach ( array( 'cta', 'cta/cta-content' ) as $path ) {
			register_block_type(
				AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/' . $path,
				array(
					// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
					'render_callback' => static function ( $attributes, $content, $block ) use ( $path ) {
						return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/' . $path . '/render.php';
					},
				)
			);
		}
	}

	/**
	 * Register the Team Members block and its person child. The parent's
	 * dashboard toggle gates both.
	 *
	 * @return void
	 */
	private static function register_team(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/team',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/team/render.php';
				},
			)
		);
		register_block_type( AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/team/team-member' );
	}

	/**
	 * Register the Form Styler block.
	 *
	 * @return void
	 */
	private static function register_form_styler(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/form-styler',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/form-styler/render.php';
				},
			)
		);
	}

	/**
	 * Register the Image Gallery block.
	 *
	 * @return void
	 */
	private static function register_image_gallery(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/image-gallery',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/image-gallery/render.php';
				},
			)
		);
	}

	/**
	 * Register the Timeline block and its event child. The parent's dashboard
	 * toggle gates both. The event renders its inner blocks itself, because its
	 * saved markup repeats the date as a deactivation fallback.
	 *
	 * @return void
	 */
	private static function register_timeline(): void {
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/timeline',
			array(
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback' => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/timeline/render.php';
				},
			)
		);
		register_block_type(
			AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/timeline/timeline-item',
			array(
				'skip_inner_blocks' => true,
				// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- required file reads callback scope.
				'render_callback'   => static function ( $attributes, $content, $block ) {
					return require AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/timeline/timeline-item/render.php';
				},
			)
		);
	}

	/**
	 * Render nothing for disabled blocks on frontend.
	 *
	 * @param string $block_content Block content.
	 * @param array  $block         Block data.
	 * @return string Modified content.
	 */
	public static function render_disabled_block_frontend( string $block_content, array $block ): string {
		// Only process on frontend (not admin).
		if ( is_admin() ) {
			return $block_content;
		}

		if ( empty( $block['blockName'] ) || 0 !== strpos( $block['blockName'], 'axiom-blocks/' ) ) {
			return $block_content;
		}

		$block_id = str_replace( 'axiom-blocks/', '', $block['blockName'] );
		if ( 'grid-item' === $block_id ) {
			$block_id = 'css-grid';
		}
		if ( 'timeline-item' === $block_id ) {
			$block_id = 'timeline';
		}
		$enabled = Blocks::get_enabled();

		// Child/internal blocks are not independently toggleable in the dashboard.
		// If a block is not in the enabled map, leave it alone so parent blocks
		// such as Tabs can render their dynamic child panels.
		if ( ! array_key_exists( $block_id, $enabled ) || ! empty( $enabled[ $block_id ] ) ) {
			return $block_content;
		}

		// Frontend: render nothing for disabled blocks.
		return '';
	}
}
