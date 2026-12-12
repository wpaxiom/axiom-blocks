<?php
/**
 * The get-design-context ability: the site's palette, fonts and sizes.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the theme.json settings a design has to be mapped onto.
 */
final class DesignContext {

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/get-design-context' => array(
				'label'               => __( 'Get the site design context', 'axiom-blocks' ),
				'description'         => __( 'Get the active theme\'s color palette, font families, font sizes, spacing scale, content and wide widths, global text and background styles, and the page templates. Map a design onto these before inventing new values.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'execute' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => Abilities::meta( Abilities::read_only() ),
			),
		);
	}

	/**
	 * Execute get-design-context.
	 *
	 * @return array
	 */
	public static function execute(): array {
		$settings = wp_get_global_settings();
		$theme    = wp_get_theme();

		return array(
			'site'          => array(
				'name'     => get_bloginfo( 'name' ),
				'url'      => home_url( '/' ),
				'language' => get_bloginfo( 'language' ),
			),
			'theme'         => array(
				'name'           => $theme->get( 'Name' ),
				'is_block_theme' => wp_is_block_theme(),
			),
			'colors'        => self::presets( $settings['color']['palette'] ?? array(), 'color' ),
			'gradients'     => self::presets( $settings['color']['gradients'] ?? array(), 'gradient' ),
			'font_families' => self::presets( $settings['typography']['fontFamilies'] ?? array(), 'fontFamily' ),
			'font_sizes'    => self::presets( $settings['typography']['fontSizes'] ?? array(), 'size' ),
			'spacing'       => self::presets( $settings['spacing']['spacingSizes'] ?? array(), 'size' ),
			'layout'        => array(
				'content_size' => $settings['layout']['contentSize'] ?? '',
				'wide_size'    => $settings['layout']['wideSize'] ?? '',
			),
			'styles'        => self::styles(),
			'templates'     => self::templates(),
			'notes'         => array(
				__( 'Axiom color attributes take hex values. Use the palette hex when a design color matches one.', 'axiom-blocks' ),
				__( 'A section\'s container width comes from its layout attribute: {"type":"constrained","contentSize":"1200px"}. Without it, the theme\'s content_size applies.', 'axiom-blocks' ),
			),
		);
	}

	/**
	 * Flatten a preset group (theme, default, custom origins) into one list.
	 *
	 * @param array  $group Preset group keyed by origin.
	 * @param string $field Value field: color, gradient, fontFamily or size.
	 * @return array
	 */
	private static function presets( array $group, string $field ): array {
		$out = array();
		foreach ( array( 'custom', 'theme', 'default' ) as $origin ) {
			foreach ( (array) ( $group[ $origin ] ?? array() ) as $preset ) {
				if ( empty( $preset['slug'] ) || ! isset( $preset[ $field ] ) ) {
					continue;
				}
				$out[] = array(
					'slug'   => $preset['slug'],
					'name'   => $preset['name'] ?? $preset['slug'],
					'value'  => $preset[ $field ],
					'origin' => $origin,
				);
			}
		}
		return $out;
	}

	/**
	 * Global text, background, link and heading styles.
	 *
	 * @return array
	 */
	private static function styles(): array {
		$styles = wp_get_global_styles();
		return array(
			'background' => $styles['color']['background'] ?? '',
			'text'       => $styles['color']['text'] ?? '',
			'body_font'  => $styles['typography']['fontFamily'] ?? '',
			'body_size'  => $styles['typography']['fontSize'] ?? '',
			'link'       => $styles['elements']['link']['color']['text'] ?? '',
			'heading'    => array(
				'font'   => $styles['elements']['heading']['typography']['fontFamily'] ?? '',
				'weight' => $styles['elements']['heading']['typography']['fontWeight'] ?? '',
				'color'  => $styles['elements']['heading']['color']['text'] ?? '',
			),
		);
	}

	/**
	 * Page templates the theme offers, for create-page's template field.
	 *
	 * @return array
	 */
	private static function templates(): array {
		$out = array();
		foreach ( wp_get_theme()->get_page_templates( null, 'page' ) as $slug => $name ) {
			$out[] = array(
				'slug' => $slug,
				'name' => $name,
			);
		}
		return $out;
	}
}
