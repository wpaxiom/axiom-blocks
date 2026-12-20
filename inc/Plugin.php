<?php
/**
 * Axiom Blocks Plugin
 *
 *  █████╗ ██╗  ██╗██╗ ██████╗ ███╗   ███╗    ██████╗ ██╗      ██████╗  ██████╗██╗  ██╗███████╗
 * ██╔══██╗╚██╗██╔╝██║██╔═══██╗████╗ ████║    ██╔══██╗██║     ██╔═══██╗██╔════╝██║ ██╔╝██╔════╝
 * ███████║ ╚███╔╝ ██║██║   ██║██╔████╔██║    ██████╔╝██║     ██║   ██║██║     █████╔╝ ███████╗
 * ██╔══██║ ██╔██╗ ██║██║   ██║██║╚██╔╝██║    ██╔══██╗██║     ██║   ██║██║     ██╔═██╗ ╚════██║
 * ██║  ██║██╔╝ ██╗██║╚██████╔╝██║ ╚═╝ ██║    ██████╔╝███████╗╚██████╔╝╚██████╗██║  ██╗███████║
 * ╚═╝  ╚═╝╚═╝  ╚═╝╚═╝ ╚═════╝ ╚═╝     ╚═╝    ╚═════╝ ╚══════╝ ╚═════╝  ╚═════╝╚═╝  ╚═╝╚══════╝
 *
 * @package AxiomBlocks
 * @since 1.0.0
 */

namespace AxiomBlocks;

use AxiomBlocks\Abilities\Abilities;
use AxiomBlocks\Admin\Dashboard;
use AxiomBlocks\Admin\Feedback;
use AxiomBlocks\Admin\Onboarding;
use AxiomBlocks\Admin\PluginLinks;
use AxiomBlocks\API\Routes;
use AxiomBlocks\Blocks\Blocks;
use AxiomBlocks\Blocks\DeviceVisibility;
use AxiomBlocks\Blocks\Interactions;
use AxiomBlocks\Blocks\Position;
use AxiomBlocks\Blocks\Entrance;
use AxiomBlocks\Blocks\FormStyler;
use AxiomBlocks\Blocks\ChildOrder;
use AxiomBlocks\Blocks\Registry;
use AxiomBlocks\Blocks\ResponsiveProps;
use AxiomBlocks\Blocks\ResponsiveSpacing;
use AxiomBlocks\Blocks\ResponsiveTypography;
use AxiomBlocks\Email\MailNotice;
use AxiomBlocks\Forms\ContactFormHandler;
use AxiomBlocks\Forms\Entries;
use AxiomBlocks\Frontend\Assets;
use AxiomBlocks\Frontend\KsesColors;
use AxiomBlocks\Frontend\ResponsiveStyles;
use AxiomBlocks\Frontend\TableOfContents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class
 *
 * Orchestrates all plugin functionality.
 */
final class Plugin {

	/**
	 * Single instance
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	const VERSION = '1.1.2';

	/**
	 * Get instance
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialize plugin
	 *
	 * @return void
	 */
	private function init(): void {
		// Register blocks.
		add_action( 'init', array( Registry::class, 'register' ) );

		// Register block category.
		add_filter( 'block_categories_all', array( $this, 'register_category' ), 10, 2 );

		// Frontend assets.
		Assets::init();

		// Table of Contents: inject heading ids + build the list on the_content.
		TableOfContents::init();

		// Per-instance responsive CSS (printed in the footer via the styles API).
		ResponsiveStyles::init();

		// Let rgb()/rgba()/hsl()/hsla() attribute values survive safecss_filter_attr.
		KsesColors::init();

		// Central responsive spacing for every Axiom block that has spacing.
		ResponsiveSpacing::init();

		// Central responsive typography for blocks with a Typography panel.
		ResponsiveTypography::init();

		// Central responsive per-block controls (columns, …) via ABResponsive.
		ResponsiveProps::init();

		// Universal hide-on-device classes for every Axiom block.
		DeviceVisibility::init();

		// Universal hover lift + transition for every Axiom block.
		Interactions::init();

		// Universal position / z-index / offsets for every Axiom block.
		Position::init();

		// Universal scroll-in entrance animation for every Axiom block.
		Entrance::init();

		// Universal per-child flex/grid order (L6 reorder).
		ChildOrder::init();

		// Form Styler: form plugins' own stylesheets in the editor.
		FormStyler::init();

		// Contact Form: the no-JS submit entry point, saved entries (post type,
		// privacy hooks, daily cron).
		ContactFormHandler::init();
		Entries::init();

		// Get started checklist: drops its cached "no block used yet" on save.
		Onboarding::init();

		// Admin UI.
		if ( is_admin() ) {
			Dashboard::init();
			Feedback::init();
			MailNotice::init();
			PluginLinks::init();
		}

		// REST API (always loaded for both admin and frontend).
		Routes::register();

		// Abilities API (WordPress 6.9+) and the MCP server for AI clients.
		Abilities::init();

		// Editor JS (runs in the parent admin page).
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );

		// the frontend style is enqueued conditionally by Frontend\Assets.
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_iframe_styles' ) );
	}

	/**
	 * Register block category
	 *
	 * @param array   $categories Block categories.
	 * @param WP_Post $_post      Post object.
	 * @return array
	 */
	public function register_category( array $categories, $_post ): array {
		return array_merge(
			$categories,
			array(
				array(
					'slug'  => 'axiom-blocks',
					'title' => __( 'Axiom Blocks', 'axiom-blocks' ),
					'icon'  => 'grid-view',
				),
			)
		);
	}

	/**
	 * Enqueue editor assets
	 *
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		wp_enqueue_script( 'axiom-blocks-editor' );

		$mimes                = get_allowed_mime_types();
		$svg_upload_supported = isset( $mimes['svg'] ) || in_array( 'image/svg+xml', $mimes, true );

		wp_localize_script(
			'axiom-blocks-editor',
			'axiomBlocksSettings',
			array(
				'enabledBlocks'      => Blocks::get_enabled(),
				'svgUploadSupported' => $svg_upload_supported,
				'canManageIcons'     => current_user_can( 'manage_options' ),
			)
		);
	}

	/**
	 * Enqueue styles that need to live inside the block-editor iframe.
	 *
	 * @return void
	 */
	public function enqueue_iframe_styles(): void {
		if ( ! is_admin() ) {
			return;
		}
		wp_enqueue_style( 'axiom-blocks-style' );
		wp_enqueue_style( 'axiom-blocks-editor-style' );
	}
}
