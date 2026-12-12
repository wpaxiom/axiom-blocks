<?php
/**
 * The search-icons ability.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

use AxiomBlocks\Blocks\CustomIcons;
use AxiomBlocks\Blocks\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds icon slugs in the built-in library and the site's custom icons.
 */
final class IconSearch {

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/search-icons' => array(
				'label'               => __( 'Search icons', 'axiom-blocks' ),
				'description'         => __( 'Find icons for Icon, Icon List, Info Box, Advanced Button and the other icon attributes. Returns slugs from the built-in Lucide library and custom:<id> references for icons uploaded to this site. Use the slug as the attribute value.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'query'       => array(
							'type'        => 'string',
							'description' => __( 'Words to match, such as "arrow right" or "coffee". Empty lists every icon.', 'axiom-blocks' ),
						),
						'limit'       => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 300,
							'default' => 50,
						),
						'include_svg' => array(
							'type'        => 'boolean',
							'description' => __( 'Also return each icon\'s SVG markup.', 'axiom-blocks' ),
							'default'     => false,
						),
					),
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
	 * Execute search-icons.
	 *
	 * @param array|null $input Ability input.
	 * @return array
	 */
	public static function execute( $input = null ): array {
		$input   = is_array( $input ) ? $input : array();
		$words   = preg_split( '/[\s\-_]+/', strtolower( (string) ( $input['query'] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY );
		$limit   = max( 1, min( 300, (int) ( $input['limit'] ?? 50 ) ) );
		$svg     = ! empty( $input['include_svg'] );
		$matches = array();

		foreach ( CustomIcons::all() as $icon ) {
			$haystack = strtolower( ( $icon['label'] ?? '' ) . ' ' . ( $icon['id'] ?? '' ) );
			if ( self::matches( $haystack, $words ) ) {
				$matches[] = self::row( (string) $icon['id'], (string) ( $icon['label'] ?? '' ), 'custom', $svg ? (string) ( $icon['svg'] ?? '' ) : null );
			}
		}

		foreach ( Icons::all() as $slug => $markup ) {
			if ( self::matches( $slug, $words ) ) {
				$matches[] = self::row( $slug, ucwords( str_replace( '-', ' ', $slug ) ), 'library', $svg ? $markup : null );
			}
		}

		return array(
			'total' => count( $matches ),
			'icons' => array_slice( $matches, 0, $limit ),
		);
	}

	/**
	 * Whether every query word appears in the haystack.
	 *
	 * @param string   $haystack Text to search.
	 * @param string[] $words    Query words.
	 * @return bool
	 */
	private static function matches( string $haystack, array $words ): bool {
		foreach ( $words as $word ) {
			if ( false === strpos( $haystack, $word ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * One result row.
	 *
	 * @param string      $slug   Icon slug or custom reference.
	 * @param string      $label  Readable name.
	 * @param string      $source `library` or `custom`.
	 * @param string|null $svg    SVG markup when requested.
	 * @return array
	 */
	private static function row( string $slug, string $label, string $source, ?string $svg ): array {
		$row = array(
			'slug'   => $slug,
			'label'  => $label,
			'source' => $source,
		);
		if ( null !== $svg ) {
			$row['svg'] = $svg;
		}
		return $row;
	}
}
