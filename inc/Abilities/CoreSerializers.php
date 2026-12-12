<?php
/**
 * Saved markup for the core blocks the server may write.
 *
 * Core blocks save static HTML that the editor re-checks against its own
 * save(), so each one here reproduces that HTML for a small attribute set.
 * Anything outside that set is rejected rather than guessed.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validation and serialization for the core block allow-list.
 */
final class CoreSerializers {

	/**
	 * Text alignment values core accepts.
	 */
	const TEXT_ALIGN = array( 'left', 'center', 'right', 'justify' );

	/**
	 * Inline HTML allowed in rich-text content.
	 *
	 * @return array
	 */
	public static function inline_html(): array {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'b'      => array(),
			'br'     => array(),
			'code'   => array(),
			'em'     => array(),
			'i'      => array(),
			'mark'   => array(
				'class' => true,
				'style' => true,
			),
			's'      => array(),
			'span'   => array(
				'class' => true,
				'style' => true,
			),
			'strong' => array(),
			'sub'    => array(),
			'sup'    => array(),
		);
	}

	/**
	 * Schema of every allowed core block.
	 *
	 * @return array<string, array>
	 */
	public static function schemas(): array {
		$text_align = array(
			'type' => 'string',
			'enum' => self::TEXT_ALIGN,
		);
		$inline     = __( 'Inline HTML only: strong, em, b, i, a, br, code, mark, s, span, sub, sup.', 'axiom-blocks' );

		return array(
			'core/paragraph' => array(
				'title'       => __( 'Paragraph', 'axiom-blocks' ),
				'description' => __( 'Body text. Styling beyond alignment goes on the Axiom block around it.', 'axiom-blocks' ),
				'attributes'  => array(
					'content'   => array(
						'type'        => 'string',
						'required'    => true,
						'description' => $inline,
					),
					'textAlign' => $text_align,
				),
				'children'    => array(),
			),
			'core/heading'   => array(
				'title'       => __( 'Heading', 'axiom-blocks' ),
				'description' => __( 'A plain heading. Prefer axiom-blocks/advanced-heading when the heading needs its own color, size or font.', 'axiom-blocks' ),
				'attributes'  => array(
					'content'   => array(
						'type'        => 'string',
						'required'    => true,
						'description' => $inline,
					),
					'level'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 6,
						'default' => 2,
					),
					'textAlign' => $text_align,
				),
				'children'    => array(),
			),
			'core/list'      => array(
				'title'       => __( 'List', 'axiom-blocks' ),
				'description' => __( 'A bulleted or numbered list. Its innerBlocks must be core/list-item blocks. Prefer axiom-blocks/icon-list for styled lists.', 'axiom-blocks' ),
				'attributes'  => array(
					'ordered' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
				'children'    => array( 'core/list-item' ),
			),
			'core/list-item' => array(
				'title'       => __( 'List item', 'axiom-blocks' ),
				'description' => __( 'One list item. Only inside core/list. Its innerBlocks may hold one nested core/list.', 'axiom-blocks' ),
				'attributes'  => array(
					'content' => array(
						'type'        => 'string',
						'required'    => true,
						'description' => $inline,
					),
				),
				'children'    => array( 'core/list' ),
				'parent'      => array( 'core/list' ),
			),
			'core/image'     => array(
				'title'       => __( 'Image', 'axiom-blocks' ),
				'description' => __( 'An image from the Media Library. Upload it with upload-media first and pass its id; the url is filled in from the attachment.', 'axiom-blocks' ),
				'attributes'  => array(
					'id'       => array(
						'type'        => 'integer',
						'required'    => true,
						'description' => __( 'Attachment ID returned by upload-media.', 'axiom-blocks' ),
					),
					'alt'      => array( 'type' => 'string' ),
					'sizeSlug' => array(
						'type'    => 'string',
						'enum'    => array( 'thumbnail', 'medium', 'large', 'full' ),
						'default' => 'large',
					),
					'align'    => array(
						'type' => 'string',
						'enum' => array( 'left', 'center', 'right', 'wide', 'full' ),
					),
				),
				'children'    => array(),
			),
			'core/spacer'    => array(
				'title'       => __( 'Spacer', 'axiom-blocks' ),
				'description' => __( 'Vertical space. Prefer padding and gap on the surrounding Axiom block.', 'axiom-blocks' ),
				'attributes'  => array(
					'height' => array(
						'type'        => 'string',
						'default'     => '100px',
						'description' => __( 'A CSS length such as 48px.', 'axiom-blocks' ),
					),
				),
				'children'    => array(),
			),
			'core/separator' => array(
				'title'       => __( 'Separator', 'axiom-blocks' ),
				'description' => __( 'A horizontal rule with the theme\'s default style. No attributes.', 'axiom-blocks' ),
				'attributes'  => array(),
				'children'    => array(),
			),
		);
	}

	/**
	 * Allowed core block names.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array_keys( self::schemas() );
	}

	/**
	 * Whether a core block is on the allow-list.
	 *
	 * @param string $name Block name.
	 * @return bool
	 */
	public static function supports( string $name ): bool {
		return array_key_exists( $name, self::schemas() );
	}

	/**
	 * Short catalog rows for list-blocks.
	 *
	 * @return array
	 */
	public static function catalog(): array {
		$rows = array();
		foreach ( self::schemas() as $name => $schema ) {
			$rows[] = array(
				'name'        => $name,
				'title'       => $schema['title'],
				'description' => $schema['description'],
				'attributes'  => array_keys( $schema['attributes'] ),
			);
		}
		return $rows;
	}

	/**
	 * Full schema of one core block for get-block-schema.
	 *
	 * @param string $name Block name.
	 * @return array
	 */
	public static function schema( string $name ): array {
		$schema = self::schemas()[ $name ];
		return array(
			'name'           => $name,
			'title'          => $schema['title'],
			'description'    => $schema['description'],
			'parent'         => $schema['parent'] ?? array(),
			'ancestor'       => array(),
			'allowed_blocks' => $schema['children'],
			'writable'       => true,
			'supports'       => array(),
			'attributes'     => $schema['attributes'],
		);
	}

	/**
	 * Validate a core block node and return its normalized attributes.
	 *
	 * @param string      $name     Block name.
	 * @param array       $attrs    Attributes as given.
	 * @param array       $children Child nodes as given.
	 * @param string|null $parent_name   Parent block name, null at the top level.
	 * @param string      $path     Node path for messages.
	 * @param array       $state    Shared errors and warnings, by reference.
	 * @return array
	 */
	public static function check( string $name, array $attrs, array $children, ?string $parent_name, string $path, array &$state ): array {
		$schema = self::schemas()[ $name ];
		$out    = array();

		if ( isset( $schema['parent'] ) && ! in_array( $parent_name, $schema['parent'], true ) ) {
			BlockTree::error(
				$state,
				$path,
				'misplaced_block',
				sprintf(
					// translators: 1: block name, 2: allowed parent names.
					__( '%1$s must sit directly inside %2$s.', 'axiom-blocks' ),
					$name,
					implode( ', ', $schema['parent'] )
				)
			);
		}

		foreach ( $attrs as $key => $value ) {
			if ( ! isset( $schema['attributes'][ $key ] ) ) {
				$suggest = Catalog::suggest( (string) $key, array_keys( $schema['attributes'] ) );
				BlockTree::error(
					$state,
					$path . '.attributes.' . $key,
					'unknown_attribute',
					sprintf(
						// translators: 1: attribute name, 2: block name, 3: allowed attribute names.
						__( '"%1$s" is not an attribute this server writes for %2$s. Allowed: %3$s.', 'axiom-blocks' ),
						$key,
						$name,
						$schema['attributes'] ? implode( ', ', array_keys( $schema['attributes'] ) ) : __( 'none', 'axiom-blocks' )
					) . ( $suggest ? ' ' . sprintf(
						// translators: %s: attribute names.
						__( 'Did you mean %s?', 'axiom-blocks' ),
						implode( ', ', $suggest )
					) : '' )
				);
				continue;
			}
			if ( null === $value ) {
				continue;
			}
			$def   = $schema['attributes'][ $key ];
			$rules = array_intersect_key( $def, array_flip( array( 'type', 'enum', 'minimum', 'maximum' ) ) );
			$valid = rest_validate_value_from_schema( $value, $rules, $key );
			if ( is_wp_error( $valid ) ) {
				BlockTree::error( $state, $path . '.attributes.' . $key, 'invalid_attribute', $valid->get_error_message() );
				continue;
			}
			$out[ $key ] = rest_sanitize_value_from_schema( $value, $rules, $key );
		}

		foreach ( $schema['attributes'] as $key => $def ) {
			if ( ! empty( $def['required'] ) && ( ! isset( $out[ $key ] ) || '' === $out[ $key ] ) ) {
				BlockTree::error(
					$state,
					$path . '.attributes.' . $key,
					'missing_attribute',
					sprintf(
						// translators: 1: attribute name, 2: block name.
						__( '%1$s needs the "%2$s" attribute.', 'axiom-blocks' ),
						$name,
						$key
					)
				);
			}
		}

		if ( isset( $out['content'] ) ) {
			$clean = force_balance_tags( wp_kses( (string) $out['content'], self::inline_html() ) );
			if ( $clean !== $out['content'] ) {
				BlockTree::warning( $state, $path . '.attributes.content', __( 'Removed HTML that is not allowed in rich text.', 'axiom-blocks' ) );
			}
			$out['content'] = $clean;
		}

		if ( 'core/image' === $name && isset( $out['id'] ) ) {
			$out = self::check_image( $out, $path, $state );
		}

		if ( 'core/spacer' === $name && isset( $out['height'] ) && ! preg_match( '/^\d+(\.\d+)?(px|em|rem|vh|vw|%)$/', $out['height'] ) ) {
			BlockTree::error( $state, $path . '.attributes.height', 'invalid_attribute', __( 'Spacer height must be a CSS length such as 48px.', 'axiom-blocks' ) );
			unset( $out['height'] );
		}

		foreach ( $children as $index => $child ) {
			$child_name = is_array( $child ) ? (string) ( $child['name'] ?? '' ) : '';
			if ( ! in_array( $child_name, $schema['children'], true ) ) {
				BlockTree::error(
					$state,
					$path . '.innerBlocks[' . $index . ']',
					'misplaced_block',
					$schema['children']
						? sprintf(
							// translators: 1: block name, 2: allowed child block names.
							__( '%1$s can only hold %2$s.', 'axiom-blocks' ),
							$name,
							implode( ', ', $schema['children'] )
						)
						: sprintf(
							// translators: %s: block name.
							__( '%s cannot hold inner blocks.', 'axiom-blocks' ),
							$name
						)
				);
			}
		}

		if ( 'core/list' === $name && ! $children ) {
			BlockTree::error( $state, $path . '.innerBlocks', 'missing_children', __( 'core/list needs at least one core/list-item.', 'axiom-blocks' ) );
		}

		return $out;
	}

	/**
	 * Resolve an image attachment and fill in its URL.
	 *
	 * @param array  $attrs Normalized attributes.
	 * @param string $path  Node path for messages.
	 * @param array  $state Shared errors and warnings, by reference.
	 * @return array
	 */
	private static function check_image( array $attrs, string $path, array &$state ): array {
		$id = (int) $attrs['id'];
		if ( ! wp_attachment_is_image( $id ) ) {
			BlockTree::error(
				$state,
				$path . '.attributes.id',
				'invalid_attachment',
				sprintf(
					// translators: %d: attachment ID.
					__( 'Attachment %d does not exist or is not an image. Upload the image with upload-media first.', 'axiom-blocks' ),
					$id
				)
			);
			return $attrs;
		}
		$size          = $attrs['sizeSlug'] ?? 'large';
		$attrs['url']  = (string) wp_get_attachment_image_url( $id, $size );
		$attrs['size'] = $size;
		if ( ! isset( $attrs['alt'] ) ) {
			$attrs['alt'] = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
		return $attrs;
	}

	/**
	 * Build the parsed-block array for a core block.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Normalized attributes.
	 * @param array  $inner Parsed inner blocks.
	 * @return array
	 */
	public static function build( string $name, array $attrs, array $inner ): array {
		switch ( $name ) {
			case 'core/paragraph':
				$align = $attrs['textAlign'] ?? '';
				$class = $align ? ' class="has-text-align-' . esc_attr( $align ) . '"' : '';
				return self::parsed( $name, self::align_attrs( $align ), array(), array( '<p' . $class . '>' . $attrs['content'] . '</p>' ) );

			case 'core/heading':
				$level   = (int) ( $attrs['level'] ?? 2 );
				$align   = $attrs['textAlign'] ?? '';
				$classes = 'wp-block-heading' . ( $align ? ' has-text-align-' . $align : '' );
				$comment = self::align_attrs( $align );
				if ( 2 !== $level ) {
					$comment = array( 'level' => $level ) + $comment;
				}
				return self::parsed( $name, $comment, array(), array( '<h' . $level . ' class="' . esc_attr( $classes ) . '">' . $attrs['content'] . '</h' . $level . '>' ) );

			case 'core/list':
				$ordered = ! empty( $attrs['ordered'] );
				$tag     = $ordered ? 'ol' : 'ul';
				return self::parsed(
					$name,
					$ordered ? array( 'ordered' => true ) : array(),
					$inner,
					array_merge( array( '<' . $tag . ' class="wp-block-list">' ), array_fill( 0, count( $inner ), null ), array( '</' . $tag . '>' ) )
				);

			case 'core/list-item':
				return self::parsed(
					$name,
					array(),
					$inner,
					array_merge( array( '<li>' . $attrs['content'] ), array_fill( 0, count( $inner ), null ), array( '</li>' ) )
				);

			case 'core/image':
				$size    = $attrs['size'] ?? 'large';
				$classes = array( 'wp-block-image' );
				if ( ! empty( $attrs['align'] ) ) {
					$classes[] = 'align' . $attrs['align'];
				}
				$classes[] = 'size-' . $size;
				$comment   = array(
					'id'              => (int) $attrs['id'],
					'sizeSlug'        => $size,
					'linkDestination' => 'none',
				);
				if ( ! empty( $attrs['align'] ) ) {
					$comment['align'] = $attrs['align'];
				}
				$img = '<img src="' . esc_url( $attrs['url'] ?? '' ) . '" alt="' . esc_attr( $attrs['alt'] ?? '' ) . '" class="wp-image-' . (int) $attrs['id'] . '"/>';
				return self::parsed( $name, $comment, array(), array( '<figure class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $img . '</figure>' ) );

			case 'core/spacer':
				$height  = $attrs['height'] ?? '100px';
				$comment = '100px' === $height ? array() : array( 'height' => $height );
				return self::parsed( $name, $comment, array(), array( '<div style="height:' . esc_attr( $height ) . '" aria-hidden="true" class="wp-block-spacer"></div>' ) );

			case 'core/separator':
			default:
				return self::parsed( 'core/separator', array(), array(), array( '<hr class="wp-block-separator has-alpha-channel-opacity"/>' ) );
		}
	}

	/**
	 * Comment attributes for core's text-align support.
	 *
	 * @param string $align Alignment, or empty.
	 * @return array
	 */
	private static function align_attrs( string $align ): array {
		if ( '' === $align ) {
			return array();
		}
		return array( 'style' => array( 'typography' => array( 'textAlign' => $align ) ) );
	}

	/**
	 * Assemble a parsed-block array for serialize_block().
	 *
	 * @param string $name    Block name.
	 * @param array  $attrs   Comment attributes.
	 * @param array  $inner   Parsed inner blocks.
	 * @param array  $content Inner content strings, with null where each inner block goes.
	 * @return array
	 */
	private static function parsed( string $name, array $attrs, array $inner, array $content ): array {
		$html = '';
		foreach ( $content as $chunk ) {
			$html .= is_string( $chunk ) ? $chunk : '';
		}
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => $inner,
			'innerHTML'    => $html,
			'innerContent' => $content,
		);
	}
}
