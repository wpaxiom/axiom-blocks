<?php
/**
 * Block tree validation and serialization, and the validate-blocks ability.
 *
 * A block tree is a list of nodes: { name, attributes, innerBlocks }. Axiom
 * blocks are written as bare comment delimiters: their save() is either inner
 * blocks only, null, or a fallback whose nullSaveDeprecation accepts an empty
 * save, so the editor loads them without a validation warning. Core blocks go
 * through CoreSerializers.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

use AxiomBlocks\Blocks\Icons;
use WP_Block_Type;
use WP_Block_Type_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a block tree against the registered schemas and turns it into markup.
 */
final class BlockTree {

	/**
	 * Deepest nesting accepted.
	 */
	const MAX_DEPTH = 12;

	/**
	 * Most nodes accepted in one tree.
	 */
	const MAX_NODES = 600;

	/**
	 * Most errors reported before stopping.
	 */
	const MAX_ERRORS = 50;

	/**
	 * Schema keywords that rest_validate_value_from_schema understands.
	 */
	const SCHEMA_KEYWORDS = array( 'type', 'enum', 'items', 'properties', 'minimum', 'maximum' );

	/**
	 * JSON Schema types the REST validator accepts.
	 */
	const SCHEMA_TYPES = array( 'array', 'object', 'string', 'number', 'integer', 'boolean', 'null' );

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/validate-blocks' => array(
				'label'               => __( 'Validate a block tree', 'axiom-blocks' ),
				'description'         => __( 'Check a block tree before saving it: unknown blocks or attributes, wrong value types, blocks in the wrong parent, missing images. Returns every error with its path, plus the normalized tree that create-page would save. Fix every error, then call create-page.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'blocks' => self::blocks_schema(),
					),
					'required'             => array( 'blocks' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'validate' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => Abilities::meta( Abilities::read_only() ),
			),
		);
	}

	/**
	 * Input schema of a block tree.
	 *
	 * @return array
	 */
	public static function blocks_schema(): array {
		return array(
			'type'        => 'array',
			'description' => __( 'Top-level blocks, in page order. Each node is { "name": "axiom-blocks/advanced-section", "attributes": { ... }, "innerBlocks": [ nodes ] }. innerBlocks nests the same node shape.', 'axiom-blocks' ),
			'minItems'    => 1,
			'items'       => array(
				'type'       => 'object',
				'properties' => array(
					'name'        => array(
						'type'      => 'string',
						'minLength' => 1,
					),
					'attributes'  => array( 'type' => 'object' ),
					'innerBlocks' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'name' ),
			),
		);
	}

	/**
	 * Execute validate-blocks.
	 *
	 * @param array|null $input Ability input.
	 * @return array
	 */
	public static function validate( $input = null ): array {
		$result = self::check( is_array( $input ) ? (array) ( $input['blocks'] ?? array() ) : array() );
		return array(
			'valid'       => empty( $result['errors'] ),
			'block_count' => $result['count'],
			'errors'      => $result['errors'],
			'warnings'    => $result['warnings'],
			'normalized'  => $result['blocks'],
		);
	}

	/**
	 * Validate and normalize a block tree.
	 *
	 * @param array $blocks Top-level nodes.
	 * @return array{blocks: array, errors: array, warnings: array, count: int}
	 */
	public static function check( array $blocks ): array {
		$blocks = json_decode( (string) wp_json_encode( $blocks ), true );
		$state  = array(
			'errors'   => array(),
			'warnings' => array(),
			'count'    => 0,
		);

		$normalized = self::check_list( is_array( $blocks ) ? $blocks : array(), null, array(), 'blocks', 1, $state );

		if ( ! $normalized && ! $state['errors'] ) {
			self::error( $state, 'blocks', 'empty_tree', __( 'The block tree is empty.', 'axiom-blocks' ) );
		}

		return array(
			'blocks'   => $normalized,
			'errors'   => $state['errors'],
			'warnings' => $state['warnings'],
			'count'    => $state['count'],
		);
	}

	/**
	 * Serialize a normalized tree to post content.
	 *
	 * @param array $blocks Normalized top-level nodes from check().
	 * @return string
	 */
	public static function serialize( array $blocks ): string {
		return serialize_blocks( array_map( array( __CLASS__, 'to_parsed' ), $blocks ) );
	}

	/**
	 * Record an error.
	 *
	 * @param array  $state   Shared state, by reference.
	 * @param string $path    Node or attribute path.
	 * @param string $code    Error code.
	 * @param string $message Message.
	 * @return void
	 */
	public static function error( array &$state, string $path, string $code, string $message ): void {
		if ( count( $state['errors'] ) >= self::MAX_ERRORS ) {
			return;
		}
		$state['errors'][] = array(
			'path'    => $path,
			'code'    => $code,
			'message' => $message,
		);
	}

	/**
	 * Record a warning.
	 *
	 * @param array  $state   Shared state, by reference.
	 * @param string $path    Node or attribute path.
	 * @param string $message Message.
	 * @return void
	 */
	public static function warning( array &$state, string $path, string $message ): void {
		$state['warnings'][] = array(
			'path'    => $path,
			'message' => $message,
		);
	}

	/**
	 * Check a list of sibling nodes.
	 *
	 * @param array       $nodes     Nodes.
	 * @param string|null $parent_name    Parent block name.
	 * @param string[]    $ancestors Ancestor block names, outermost first.
	 * @param string      $path      Path of the list.
	 * @param int         $depth     Nesting depth.
	 * @param array       $state     Shared state, by reference.
	 * @return array
	 */
	private static function check_list( array $nodes, ?string $parent_name, array $ancestors, string $path, int $depth, array &$state ): array {
		$out = array();
		foreach ( array_values( $nodes ) as $index => $node ) {
			$checked = self::check_node( $node, $parent_name, $ancestors, $path . '[' . $index . ']', $depth, $state );
			if ( null !== $checked ) {
				$out[] = $checked;
			}
		}
		return $out;
	}

	/**
	 * Check one node and its children.
	 *
	 * @param mixed       $node      Node as given.
	 * @param string|null $parent_name    Parent block name.
	 * @param string[]    $ancestors Ancestor block names.
	 * @param string      $path      Node path.
	 * @param int         $depth     Nesting depth.
	 * @param array       $state     Shared state, by reference.
	 * @return array|null Normalized node, or null when it cannot be kept.
	 */
	private static function check_node( $node, ?string $parent_name, array $ancestors, string $path, int $depth, array &$state ): ?array {
		++$state['count'];
		if ( self::MAX_NODES + 1 === $state['count'] ) {
			self::error(
				$state,
				$path,
				'too_many_blocks',
				sprintf(
					// translators: %d: maximum number of blocks.
					__( 'A page can hold at most %d blocks.', 'axiom-blocks' ),
					self::MAX_NODES
				)
			);
		}
		if ( $state['count'] > self::MAX_NODES ) {
			return null;
		}
		if ( $depth > self::MAX_DEPTH ) {
			self::error(
				$state,
				$path,
				'too_deep',
				sprintf(
					// translators: %d: maximum nesting depth.
					__( 'Blocks can nest at most %d levels deep.', 'axiom-blocks' ),
					self::MAX_DEPTH
				)
			);
			return null;
		}
		if ( ! is_array( $node ) || empty( $node['name'] ) || ! is_string( $node['name'] ) ) {
			self::error( $state, $path, 'missing_name', __( 'Every block needs a "name".', 'axiom-blocks' ) );
			return null;
		}

		$name     = $node['name'];
		$attrs    = $node['attributes'] ?? array();
		$children = $node['innerBlocks'] ?? array();
		if ( ! is_array( $attrs ) ) {
			self::error( $state, $path . '.attributes', 'invalid_attributes', __( '"attributes" must be an object.', 'axiom-blocks' ) );
			$attrs = array();
		}
		if ( ! is_array( $children ) ) {
			self::error( $state, $path . '.innerBlocks', 'invalid_children', __( '"innerBlocks" must be an array.', 'axiom-blocks' ) );
			$children = array();
		}

		self::check_parent_allows( $name, $parent_name, $path, $state );

		if ( CoreSerializers::supports( $name ) ) {
			$attrs = CoreSerializers::check( $name, $attrs, $children, $parent_name, $path, $state );
		} elseif ( Catalog::is_available( $name ) ) {
			$type = WP_Block_Type_Registry::get_instance()->get_registered( $name );
			if ( ! Catalog::is_writable( $name ) ) {
				self::error(
					$state,
					$path,
					'not_writable',
					sprintf(
						// translators: %s: block name.
						__( '%s cannot be written by this server yet. Leave it out of the page.', 'axiom-blocks' ),
						$name
					)
				);
			}
			self::check_placement( $type, $parent_name, $ancestors, $path, $state );
			$attrs = self::editor_parity( $name, self::check_attributes( $type, $attrs, $path, $state ) );
			self::check_render_rules( $name, $attrs, $path, $state );
		} else {
			$error = Catalog::unknown_block_error( $name );
			self::error( $state, $path, 'unknown_block', $error->get_error_message() );
			return null;
		}

		$kids = self::check_list( $children, $name, array_merge( $ancestors, array( $name ) ), $path . '.innerBlocks', $depth + 1, $state );

		return array(
			'name'        => $name,
			'attributes'  => $attrs,
			'innerBlocks' => $kids,
		);
	}

	/**
	 * Check that the parent's allowedBlocks accepts this block.
	 *
	 * @param string      $name   Block name.
	 * @param string|null $parent_name Parent block name.
	 * @param string      $path   Node path.
	 * @param array       $state  Shared state, by reference.
	 * @return void
	 */
	private static function check_parent_allows( string $name, ?string $parent_name, string $path, array &$state ): void {
		if ( null === $parent_name || CoreSerializers::supports( $parent_name ) ) {
			return;
		}
		$parent_type = WP_Block_Type_Registry::get_instance()->get_registered( $parent_name );
		$allowed     = $parent_type ? (array) $parent_type->allowed_blocks : array();
		if ( $allowed && ! in_array( $name, $allowed, true ) ) {
			self::error(
				$state,
				$path,
				'misplaced_block',
				sprintf(
					// translators: 1: parent block name, 2: allowed child block names.
					__( '%1$s only accepts %2$s inside it.', 'axiom-blocks' ),
					$parent_name,
					implode( ', ', $allowed )
				)
			);
		}
	}

	/**
	 * Check the block's own parent and ancestor rules.
	 *
	 * @param WP_Block_Type $type      Block type.
	 * @param string|null   $parent_name    Parent block name.
	 * @param string[]      $ancestors Ancestor block names.
	 * @param string        $path      Node path.
	 * @param array         $state     Shared state, by reference.
	 * @return void
	 */
	private static function check_placement( WP_Block_Type $type, ?string $parent_name, array $ancestors, string $path, array &$state ): void {
		$parents = (array) $type->parent;
		if ( $parents && ! in_array( $parent_name, $parents, true ) ) {
			self::error(
				$state,
				$path,
				'misplaced_block',
				sprintf(
					// translators: 1: block name, 2: allowed parent block names.
					__( '%1$s must sit directly inside %2$s.', 'axiom-blocks' ),
					$type->name,
					implode( ', ', $parents )
				)
			);
		}
		$required = (array) $type->ancestor;
		if ( $required && ! array_intersect( $required, $ancestors ) ) {
			self::error(
				$state,
				$path,
				'misplaced_block',
				sprintf(
					// translators: 1: block name, 2: allowed ancestor block names.
					__( '%1$s must sit somewhere inside %2$s.', 'axiom-blocks' ),
					$type->name,
					implode( ', ', $required )
				)
			);
		}
	}

	/**
	 * Check and normalize an Axiom block's attributes.
	 *
	 * @param WP_Block_Type $type  Block type.
	 * @param array         $attrs Attributes as given.
	 * @param string        $path  Node path.
	 * @param array         $state Shared state, by reference.
	 * @return array
	 */
	private static function check_attributes( WP_Block_Type $type, array $attrs, string $path, array &$state ): array {
		$defs = (array) $type->attributes;
		$out  = array();

		foreach ( $attrs as $key => $value ) {
			$key       = (string) $key;
			$attr_path = $path . '.attributes.' . $key;

			if ( ! isset( $defs[ $key ] ) || in_array( $key, Catalog::HIDDEN_ATTRIBUTES, true ) ) {
				$suggest = Catalog::suggest( $key, array_keys( $defs ) );
				self::error(
					$state,
					$attr_path,
					'unknown_attribute',
					sprintf(
						// translators: 1: attribute name, 2: block name.
						__( '%2$s has no attribute "%1$s". Check get-block-schema.', 'axiom-blocks' ),
						$key,
						$type->name
					) . ( $suggest ? ' ' . sprintf(
						// translators: %s: attribute names.
						__( 'Did you mean %s?', 'axiom-blocks' ),
						implode( ', ', $suggest )
					) : '' )
				);
				continue;
			}

			$def = $defs[ $key ];
			if ( isset( $def['source'] ) ) {
				self::error( $state, $attr_path, 'sourced_attribute', __( 'This attribute is read from saved HTML and cannot be set here.', 'axiom-blocks' ) );
				continue;
			}
			if ( null === $value ) {
				continue;
			}

			$value = self::normalize_colors( $value, $attr_path, $state );
			$rules = self::rules( $def );
			if ( $rules ) {
				$valid = rest_validate_value_from_schema( $value, $rules, $key );
				if ( is_wp_error( $valid ) ) {
					self::error( $state, $attr_path, 'invalid_attribute', $valid->get_error_message() );
					continue;
				}
				$value = rest_sanitize_value_from_schema( $value, $rules, $key );
			}

			if ( is_array( $value ) ) {
				$type_name = $def['type'] ?? '';
				$value     = self::drop_empty_objects( $value, 'object' === $type_name );
				if ( null === $value ) {
					continue;
				}
			}

			$value = self::fill_image_urls( $value, $key, $attr_path, $state );
			self::scan_external_images( $value, $attr_path, $state );
			$out[ $key ] = $value;
		}

		return $out;
	}

	/**
	 * Report values that pass the schema but that the block's render drops.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Normalized attributes.
	 * @param string $path  Node path.
	 * @param array  $state Shared state, by reference.
	 * @return void
	 */
	private static function check_render_rules( string $name, array $attrs, string $path, array &$state ): void {
		self::check_icons( $attrs, $path . '.attributes', $state );

		if ( 'axiom-blocks/advanced-section' === $name && in_array( $attrs['horizontalAlign'] ?? '', array( 'left', 'right' ), true ) && 'flex' !== ( $attrs['layoutType'] ?? '' ) ) {
			self::warning( $state, $path . '.attributes.horizontalAlign', __( 'horizontalAlign moves the whole content column to the edge of the section, outside the content width. To align text, leave it out and set the text alignment on each block.', 'axiom-blocks' ) );
		}

		if ( 'axiom-blocks/css-grid' !== $name ) {
			return;
		}
		foreach ( array( 'columnTemplate', 'rowTemplate' ) as $base ) {
			foreach ( array( '', 'Tablet', 'Mobile' ) as $device ) {
				$key   = $base . $device;
				$value = (string) ( $attrs[ $key ] ?? '' );
				if ( '' !== $value && ! self::is_safe_track_list( $value ) ) {
					self::error(
						$state,
						$path . '.attributes.' . $key,
						'invalid_tracks',
						sprintf(
							// translators: %s: the track list as given.
							__( 'CSS Grid ignores "%s" and falls back to equal columns. Use up to 12 space-separated sizes in fr, px, rem, em, %%, vw or vh, or auto, min-content and max-content, such as "1fr 604px". minmax() is accepted only as repeat(3, minmax(0, 1fr)) or repeat(auto-fit, minmax(240px, 1fr)).', 'axiom-blocks' ),
							$value
						)
					);
				}
			}
		}
	}

	/**
	 * Fill in the url of an image given only by its Media Library id, as the
	 * blocks draw images from the url.
	 *
	 * @param mixed  $value Attribute value.
	 * @param string $key   Attribute or array key.
	 * @param string $path  Path of the value.
	 * @param array  $state Shared state, by reference.
	 * @return mixed
	 */
	private static function fill_image_urls( $value, string $key, string $path, array &$state ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( preg_match( '/image|photo|avatar/i', $key ) && isset( $value['id'] ) && is_numeric( $value['id'] ) && empty( $value['url'] ) ) {
			$url = wp_get_attachment_url( (int) $value['id'] );
			if ( $url ) {
				$value['url'] = $url;
			} else {
				self::error(
					$state,
					$path . '.id',
					'unknown_attachment',
					sprintf(
						// translators: %d: attachment id.
						__( 'The Media Library has no item with id %d. Upload the image with upload-media and use the id and url it returns.', 'axiom-blocks' ),
						(int) $value['id']
					)
				);
			}
			return $value;
		}
		foreach ( $value as $sub => $item ) {
			$value[ $sub ] = self::fill_image_urls( $item, (string) $sub, $path . '.' . $sub, $state );
		}
		return $value;
	}

	/**
	 * Warn about icon names the library does not have, which render as nothing.
	 *
	 * @param array  $value Attributes, or a list inside them.
	 * @param string $path  Path of the value.
	 * @param array  $state Shared state, by reference.
	 * @return void
	 */
	private static function check_icons( array $value, string $path, array &$state ): void {
		foreach ( $value as $key => $item ) {
			if ( is_array( $item ) ) {
				self::check_icons( $item, $path . '.' . $key, $state );
			} elseif ( in_array( $key, array( 'icon', 'iconSlug' ), true ) && is_string( $item ) && '' !== $item && '' === Icons::get( $item ) ) {
				self::warning(
					$state,
					$path . '.' . $key,
					sprintf(
						// translators: %s: icon name.
						__( 'There is no icon named "%s", so nothing shows. Find one with search-icons.', 'axiom-blocks' ),
						$item
					)
				);
			}
		}
	}

	/**
	 * The track list check that CSS Grid's render.php and tracks.js apply.
	 *
	 * @param string $value Track list.
	 * @return bool
	 */
	private static function is_safe_track_list( string $value ): bool {
		$value = (string) preg_replace( '/\s+/', ' ', trim( $value ) );
		if ( preg_match( '/^repeat\(\d{1,2},\s*minmax\(0,\s*1fr\)\)$/i', $value )
			|| preg_match( '/^repeat\((?:auto-fit|auto-fill),\s*minmax\((?:\d+(?:\.\d+)?|\.\d+)(?:px|rem|em|%|vw|vh),\s*1fr\)\)$/i', $value ) ) {
			return true;
		}
		$tokens = explode( ' ', $value );
		if ( count( $tokens ) > 12 ) {
			return false;
		}
		foreach ( $tokens as $token ) {
			if ( ! preg_match( '/^(?:0|(?:\d+(?:\.\d+)?|\.\d+)(?:fr|px|rem|em|%|vw|vh)|auto|min-content|max-content)$/i', $token ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Add the attributes the editor writes alongside the ones a client sets.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Checked attributes.
	 * @return array
	 */
	private static function editor_parity( string $name, array $attrs ): array {
		if ( 'axiom-blocks/css-grid' === $name ) {
			return self::css_grid_tracks( $attrs );
		}
		return $attrs;
	}

	/**
	 * Write the tablet and mobile track templates that CSS Grid renders from.
	 *
	 * The editor stores a columnTemplate per device whenever the mode, column
	 * count or minimum width changes, and a grid added from the inserter starts
	 * at 2 columns on tablet and 1 on mobile. A client that sets only the
	 * counts, or nothing for smaller devices, gets the same result here.
	 *
	 * @param array $attrs Checked attributes.
	 * @return array
	 */
	private static function css_grid_tracks( array $attrs ): array {
		$devices = array( 'Tablet', 'Mobile' );
		$touched = false;
		foreach ( $devices as $device ) {
			foreach ( array( 'layoutMode', 'columns', 'minColumnWidth', 'columnTemplate' ) as $key ) {
				$touched = $touched || isset( $attrs[ $key . $device ] );
			}
		}

		$mode    = (string) ( $attrs['layoutMode'] ?? 'equal' );
		$columns = (int) ( $attrs['columns'] ?? 3 );
		$width   = (string) ( $attrs['minColumnWidth'] ?? '240px' );

		if ( ! $touched && 'equal' === $mode ) {
			$attrs['layoutModeTablet'] = 'equal';
			$attrs['columnsTablet']    = min( 2, max( 1, $columns ) );
			$attrs['layoutModeMobile'] = 'equal';
			$attrs['columnsMobile']    = 1;
		}

		foreach ( $devices as $device ) {
			$set_here = isset( $attrs[ 'layoutMode' . $device ] ) || isset( $attrs[ 'columns' . $device ] ) || isset( $attrs[ 'minColumnWidth' . $device ] );
			$mode     = (string) ( $attrs[ 'layoutMode' . $device ] ?? $mode );
			$columns  = (int) ( $attrs[ 'columns' . $device ] ?? $columns );
			$width    = (string) ( $attrs[ 'minColumnWidth' . $device ] ?? $width );

			if ( ! $set_here || isset( $attrs[ 'columnTemplate' . $device ] ) ) {
				continue;
			}
			if ( 'equal' === $mode ) {
				$attrs[ 'columnTemplate' . $device ] = sprintf( 'repeat(%d, minmax(0, 1fr))', max( 1, min( 12, $columns ) ) );
			} elseif ( 'auto-fit' === $mode && '' !== $width ) {
				$attrs[ 'columnTemplate' . $device ] = sprintf( 'repeat(auto-fit, minmax(%s, 1fr))', $width );
			}
		}

		return $attrs;
	}

	/**
	 * The part of an attribute definition the REST validator can apply.
	 *
	 * @param array $def Attribute definition.
	 * @return array Empty when the type is not a JSON Schema type.
	 */
	private static function rules( array $def ): array {
		$types = (array) ( $def['type'] ?? array() );
		if ( ! $types || array_diff( $types, self::SCHEMA_TYPES ) ) {
			return array();
		}
		return array_intersect_key( $def, array_flip( self::SCHEMA_KEYWORDS ) );
	}

	/**
	 * Drop empty objects, which JSON-encode as [] and change the value's type.
	 *
	 * @param array $value     Attribute value.
	 * @param bool  $is_object Whether the attribute is an object.
	 * @return array|null Null when an object attribute ends up empty.
	 */
	private static function drop_empty_objects( array $value, bool $is_object ): ?array {
		$is_list = ! $is_object && array_values( $value ) === $value;
		foreach ( $value as $key => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$cleaned = $item ? self::drop_empty_objects( $item, false ) : array();
			if ( ! $is_list && ! $cleaned ) {
				unset( $value[ $key ] );
				continue;
			}
			$value[ $key ] = $cleaned;
		}
		if ( $is_object && ! $value ) {
			return null;
		}
		return $value;
	}

	/**
	 * Rewrite rgb(), rgba(), hsl() and hsla() as hex, which safecss always keeps.
	 *
	 * @param mixed  $value Attribute value.
	 * @param string $path  Attribute path.
	 * @param array  $state Shared state, by reference.
	 * @return mixed
	 */
	private static function normalize_colors( $value, string $path, array &$state ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = self::normalize_colors( $item, $path . '.' . $key, $state );
			}
			return $value;
		}
		if ( ! is_string( $value ) || ! preg_match( '/\b(?:rgba?|hsla?)\(/i', $value ) ) {
			return $value;
		}
		$converted = preg_replace_callback(
			'/\b(rgba?|hsla?)\(([^)]*)\)/i',
			static function ( $found ) {
				$hex = Colors::to_hex( strtolower( $found[1] ), $found[2] );
				return null === $hex ? $found[0] : $hex;
			},
			$value
		);
		if ( $converted !== $value ) {
			self::warning(
				$state,
				$path,
				sprintf(
					// translators: 1: original color, 2: hex color.
					__( 'Converted %1$s to %2$s.', 'axiom-blocks' ),
					$value,
					$converted
				)
			);
		}
		return $converted;
	}

	/**
	 * Warn about images that are not in this site's Media Library.
	 *
	 * @param mixed  $value Attribute value.
	 * @param string $path  Attribute path.
	 * @param array  $state Shared state, by reference.
	 * @return void
	 */
	private static function scan_external_images( $value, string $path, array &$state ): void {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				self::scan_external_images( $item, $path . '.' . $key, $state );
			}
			return;
		}
		if ( ! is_string( $value ) || ! preg_match( '#^https?://[^\s]+\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?.*)?$#i', $value ) ) {
			return;
		}
		$host = wp_parse_url( $value, PHP_URL_HOST );
		if ( wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			self::warning( $state, $path, __( 'This image is not in the Media Library. Upload it with upload-media and use the returned url and id.', 'axiom-blocks' ) );
		}
	}

	/**
	 * Turn a normalized node into a parsed-block array.
	 *
	 * @param array $node Normalized node.
	 * @return array
	 */
	private static function to_parsed( array $node ): array {
		$inner = array_map( array( __CLASS__, 'to_parsed' ), $node['innerBlocks'] );

		if ( CoreSerializers::supports( $node['name'] ) ) {
			return CoreSerializers::build( $node['name'], $node['attributes'], $inner );
		}

		return array(
			'blockName'    => $node['name'],
			'attrs'        => $node['attributes'],
			'innerBlocks'  => $inner,
			'innerHTML'    => '',
			'innerContent' => array_fill( 0, count( $inner ), null ),
		);
	}
}
