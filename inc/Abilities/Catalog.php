<?php
/**
 * Block catalog abilities: list-blocks and get-block-schema.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

use AxiomBlocks\Blocks\Blocks;
use WP_Block_Type;
use WP_Block_Type_Registry;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an AI client can build with, and each block's attribute schema.
 */
final class Catalog {

	/**
	 * Block families whose saved HTML cannot be written from PHP yet. A name
	 * matches when it equals an entry or starts with it followed by `-`.
	 */
	const UNWRITABLE = array(
		'axiom-blocks/content-slider',
		'axiom-blocks/slide',
		'axiom-blocks/post-filter',
		'axiom-blocks/contact-form',
	);

	/**
	 * The Axiom block to use instead of a core block the server does not write.
	 */
	const CORE_ALTERNATIVES = array(
		'core/group'      => 'axiom-blocks/advanced-section',
		'core/cover'      => 'axiom-blocks/advanced-section',
		'core/columns'    => 'axiom-blocks/css-grid',
		'core/column'     => 'axiom-blocks/grid-item',
		'core/media-text' => 'axiom-blocks/css-grid',
		'core/buttons'    => 'axiom-blocks/button-group',
		'core/button'     => 'axiom-blocks/advanced-button',
		'core/quote'      => 'axiom-blocks/testimonials',
		'core/details'    => 'axiom-blocks/accordion',
		'core/query'      => 'axiom-blocks/post-grid',
	);

	/**
	 * Dashboard ID for blocks that have no row of their own and no parent.
	 */
	const CONFIG_ALIASES = array(
		'button-group' => 'advanced-button',
	);

	/**
	 * Attributes that are editor bookkeeping, not design.
	 */
	const HIDDEN_ATTRIBUTES = array( 'lock', 'metadata' );

	/**
	 * Block supports worth reporting to a client.
	 */
	const REPORTED_SUPPORTS = array( 'align', 'anchor', 'layout', 'color', 'spacing', 'typography', 'shadow', '__experimentalBorder' );

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/list-blocks'      => array(
				'label'               => __( 'List Axiom blocks', 'axiom-blocks' ),
				'description'         => __( 'List the blocks available for building a page: every enabled Axiom block with its purpose, category, parent and child rules and whether it can be written yet, plus the core blocks the server can write and a design guide to follow. Call this before planning a page.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'category' => array(
							'type'        => 'string',
							'description' => __( 'Only list blocks in this category, such as layout, content or woocommerce.', 'axiom-blocks' ),
						),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'list_blocks' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => Abilities::meta( Abilities::read_only() ),
			),
			'axiom-blocks/get-block-schema' => array(
				'label'               => __( 'Get a block schema', 'axiom-blocks' ),
				'description'         => __( 'Get one block\'s attributes (type, default and allowed values), its supports and its parent and child rules. Call it for every block before using it, and only set attributes it lists.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'name' => array(
							'type'        => 'string',
							'description' => __( 'Block name, such as axiom-blocks/advanced-section or core/paragraph.', 'axiom-blocks' ),
							'minLength'   => 1,
						),
					),
					'required'             => array( 'name' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'get_block_schema' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => Abilities::meta( Abilities::read_only() ),
			),
		);
	}

	/**
	 * Execute list-blocks.
	 *
	 * @param array|null $input Ability input.
	 * @return array
	 */
	public static function list_blocks( $input = null ): array {
		$category = is_array( $input ) && isset( $input['category'] ) ? sanitize_key( $input['category'] ) : '';
		$config   = self::config();
		$blocks   = array();

		foreach ( self::block_types() as $name => $type ) {
			$row = $config[ self::config_id( $name ) ] ?? array();
			if ( '' !== $category && ( $row['category'] ?? '' ) !== $category ) {
				continue;
			}
			$blocks[] = array(
				'name'           => $name,
				'title'          => (string) $type->title,
				'description'    => (string) $type->description,
				'category'       => $row['category'] ?? '',
				'tier'           => $row['tier'] ?? 'free',
				'parent'         => (array) $type->parent,
				'ancestor'       => (array) $type->ancestor,
				'allowed_blocks' => (array) $type->allowed_blocks,
				'writable'       => self::is_writable( $name ),
			);
		}

		return array(
			'blocks'      => $blocks,
			'core_blocks' => '' === $category ? CoreSerializers::catalog() : array(),
			'design'      => DesignGuide::rules(),
			'notes'       => array(
				__( 'Blocks with writable=false cannot be saved by this server yet. Leave them out of the page.', 'axiom-blocks' ),
				__( 'A block with a parent list can only sit directly inside one of those blocks. A block with an ancestor list must sit somewhere inside one of them.', 'axiom-blocks' ),
				__( 'Only the core blocks listed under core_blocks can be written, with only the attributes their schema lists. Use Axiom blocks for headings, buttons, icons, sections and grids that need styling.', 'axiom-blocks' ),
			),
		);
	}

	/**
	 * Execute get-block-schema.
	 *
	 * @param array|null $input Ability input.
	 * @return array|WP_Error
	 */
	public static function get_block_schema( $input = null ) {
		$name = is_array( $input ) ? (string) ( $input['name'] ?? '' ) : '';

		if ( CoreSerializers::supports( $name ) ) {
			return CoreSerializers::schema( $name );
		}

		if ( ! self::is_available( $name ) ) {
			return self::unknown_block_error( $name );
		}

		$type = WP_Block_Type_Registry::get_instance()->get_registered( $name );

		return array(
			'name'           => $name,
			'title'          => (string) $type->title,
			'description'    => (string) $type->description,
			'parent'         => (array) $type->parent,
			'ancestor'       => (array) $type->ancestor,
			'allowed_blocks' => (array) $type->allowed_blocks,
			'writable'       => self::is_writable( $name ),
			'supports'       => self::supports_summary( $type ),
			'attributes'     => self::attributes( $type ),
		);
	}

	/**
	 * Registered Axiom block types that are enabled on this site.
	 *
	 * @return array<string, WP_Block_Type>
	 */
	public static function block_types(): array {
		$types = array();
		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( self::is_available( $name ) ) {
				$types[ $name ] = $type;
			}
		}
		ksort( $types );
		return $types;
	}

	/**
	 * Whether a block is an enabled Axiom block registered on this site.
	 *
	 * @param string $name Block name.
	 * @return bool
	 */
	public static function is_available( string $name ): bool {
		if ( ! self::in_namespace( $name ) ) {
			return false;
		}
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
			return false;
		}
		$enabled = Blocks::get_enabled();
		$id      = self::config_id( $name );
		return ! array_key_exists( $id, $enabled ) || ! empty( $enabled[ $id ] );
	}

	/**
	 * Whether this server can write the block's saved markup.
	 *
	 * @param string $name Block name.
	 * @return bool
	 */
	public static function is_writable( string $name ): bool {
		foreach ( self::UNWRITABLE as $family ) {
			if ( $name === $family || 0 === strpos( $name, $family . '-' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Closest known block names to an unknown one.
	 *
	 * @param string   $needle   Unknown value.
	 * @param string[] $haystack Known values.
	 * @param int      $limit    Maximum suggestions.
	 * @return string[]
	 */
	public static function suggest( string $needle, array $haystack, int $limit = 3 ): array {
		$scores = array();
		$short  = strtolower( preg_replace( '#^[a-z0-9-]+/#', '', $needle ) );
		foreach ( $haystack as $candidate ) {
			$candidate_short = strtolower( preg_replace( '#^[a-z0-9-]+/#', '', $candidate ) );
			$score           = levenshtein( $short, $candidate_short );
			if ( '' !== $short && false !== strpos( $candidate_short, $short ) ) {
				$score = 0;
			}
			$scores[ $candidate ] = $score;
		}
		asort( $scores );
		$max  = max( 3, (int) ceil( strlen( $short ) / 2 ) );
		$near = array();
		foreach ( $scores as $candidate => $score ) {
			if ( $score <= $max ) {
				$near[] = $candidate;
			}
		}
		return array_slice( $near, 0, $limit );
	}

	/**
	 * Error for a block name that is not available.
	 *
	 * @param string $name Block name.
	 * @return WP_Error
	 */
	public static function unknown_block_error( string $name ): WP_Error {
		$known       = array_merge( array_keys( self::block_types() ), CoreSerializers::names() );
		$suggestions = isset( self::CORE_ALTERNATIVES[ $name ] ) ? array( self::CORE_ALTERNATIVES[ $name ] ) : self::suggest( $name, $known );
		$message     = sprintf(
			// translators: %s: block name.
			__( 'Unknown or unavailable block "%s".', 'axiom-blocks' ),
			$name
		);
		if ( isset( self::CORE_ALTERNATIVES[ $name ] ) ) {
			$message .= ' ' . sprintf(
				// translators: %s: block name.
				__( 'Use %s instead.', 'axiom-blocks' ),
				self::CORE_ALTERNATIVES[ $name ]
			);
		} elseif ( $suggestions ) {
			$message .= ' ' . sprintf(
				// translators: %s: comma-separated block names.
				__( 'Did you mean: %s?', 'axiom-blocks' ),
				implode( ', ', $suggestions )
			);
		}
		return new WP_Error( 'axiom_blocks_unknown_block', $message );
	}

	/**
	 * Whether the name belongs to a namespace this catalog serves.
	 *
	 * @param string $name Block name.
	 * @return bool
	 */
	private static function in_namespace( string $name ): bool {
		/**
		 * Filters the block namespaces the AI catalog serves.
		 *
		 * @since 1.1.1
		 *
		 * @param string[] $namespaces Namespaces without the trailing slash.
		 */
		$namespaces = (array) apply_filters( 'axiom_blocks_ai_namespaces', array( 'axiom-blocks' ) );
		foreach ( $namespaces as $namespace ) {
			if ( 0 === strpos( $name, $namespace . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Block config rows keyed by dashboard ID.
	 *
	 * @return array<string, array>
	 */
	private static function config(): array {
		$rows = array();
		foreach ( Blocks::get_all() as $row ) {
			$rows[ $row['id'] ] = $row;
		}
		return $rows;
	}

	/**
	 * Dashboard ID that governs a block. Child blocks follow their parent.
	 *
	 * @param string $name  Block name.
	 * @param int    $depth Recursion guard.
	 * @return string
	 */
	private static function config_id( string $name, int $depth = 0 ): string {
		$id     = preg_replace( '#^[a-z0-9-]+/#', '', $name );
		$config = self::config();
		if ( isset( self::CONFIG_ALIASES[ $id ] ) ) {
			return self::CONFIG_ALIASES[ $id ];
		}
		if ( isset( $config[ $id ] ) || $depth > 3 ) {
			return $id;
		}
		$type    = WP_Block_Type_Registry::get_instance()->get_registered( $name );
		$parents = $type ? array_merge( (array) $type->parent, (array) $type->ancestor ) : array();
		foreach ( $parents as $parent ) {
			if ( self::in_namespace( $parent ) ) {
				return self::config_id( $parent, $depth + 1 );
			}
		}
		return $id;
	}

	/**
	 * Attribute schema for a client: type, default and allowed values.
	 *
	 * @param WP_Block_Type $type Block type.
	 * @return array<string, array>
	 */
	private static function attributes( WP_Block_Type $type ): array {
		$out = array();
		foreach ( (array) $type->attributes as $key => $def ) {
			if ( in_array( $key, self::HIDDEN_ATTRIBUTES, true ) || isset( $def['source'] ) ) {
				continue;
			}
			$entry = array( 'type' => $def['type'] ?? 'any' );
			foreach ( array( 'default', 'enum', 'items' ) as $field ) {
				if ( array_key_exists( $field, $def ) ) {
					$entry[ $field ] = $def[ $field ];
				}
			}
			$out[ $key ] = $entry;
		}
		return $out;
	}

	/**
	 * The block supports a client needs to know about.
	 *
	 * @param WP_Block_Type $type Block type.
	 * @return array
	 */
	private static function supports_summary( WP_Block_Type $type ): array {
		$supports = (array) $type->supports;
		return array_intersect_key( $supports, array_flip( self::REPORTED_SUPPORTS ) );
	}
}
