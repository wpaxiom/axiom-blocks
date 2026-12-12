<?php
/**
 * The create-page ability.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves a validated block tree as a new page or post.
 */
final class Pages {

	/**
	 * Post types a page can be created as.
	 */
	const POST_TYPES = array( 'page', 'post' );

	/**
	 * Statuses a page can be created with. Draft is the default.
	 */
	const STATUSES = array( 'draft', 'pending', 'private', 'publish' );

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/create-page' => array(
				'label'               => __( 'Create a page from blocks', 'axiom-blocks' ),
				'description'         => __( 'Validate a block tree and save it as a new draft page or post. Refuses the tree when validate-blocks would report any error. Returns the edit and preview links. Creates a draft unless status says otherwise and the user may publish.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'title'     => array(
							'type'      => 'string',
							'minLength' => 1,
						),
						'blocks'    => BlockTree::blocks_schema(),
						'post_type' => array(
							'type'    => 'string',
							'enum'    => self::POST_TYPES,
							'default' => 'page',
						),
						'status'    => array(
							'type'    => 'string',
							'enum'    => self::STATUSES,
							'default' => 'draft',
						),
						'slug'      => array( 'type' => 'string' ),
						'parent'    => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'description' => __( 'Parent page ID, for pages only.', 'axiom-blocks' ),
						),
						'template'  => array(
							'type'        => 'string',
							'description' => __( 'A template slug from get-design-context, such as a full-width or no-title template.', 'axiom-blocks' ),
						),
					),
					'required'             => array( 'title', 'blocks' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'create' ),
				'permission_callback' => array( __CLASS__, 'can_create' ),
				'meta'                => Abilities::meta(
					array(
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					)
				),
			),
		);
	}

	/**
	 * Permission: create posts of this type, and publish when asked to.
	 *
	 * @param array|null $input Ability input.
	 * @return bool
	 */
	public static function can_create( $input = null ): bool {
		$input = is_array( $input ) ? $input : array();
		$type  = get_post_type_object( (string) ( $input['post_type'] ?? 'page' ) );
		if ( ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			return false;
		}
		$status = (string) ( $input['status'] ?? 'draft' );
		if ( in_array( $status, array( 'publish', 'private' ), true ) ) {
			return current_user_can( $type->cap->publish_posts );
		}
		return true;
	}

	/**
	 * Execute create-page.
	 *
	 * @param array|null $input Ability input.
	 * @return array|WP_Error
	 */
	public static function create( $input = null ) {
		$input = is_array( $input ) ? $input : array();
		$check = BlockTree::check( (array) ( $input['blocks'] ?? array() ) );

		if ( $check['errors'] ) {
			$lines = array();
			foreach ( array_slice( $check['errors'], 0, 15 ) as $error ) {
				$lines[] = $error['path'] . ': ' . $error['message'];
			}
			return new WP_Error(
				'axiom_blocks_invalid_blocks',
				sprintf(
					// translators: 1: number of errors, 2: error list.
					__( 'Nothing was saved. The block tree has %1$d errors: %2$s', 'axiom-blocks' ),
					count( $check['errors'] ),
					implode( ' | ', $lines )
				)
			);
		}

		$post_type = (string) ( $input['post_type'] ?? 'page' );
		$status    = (string) ( $input['status'] ?? 'draft' );
		if ( ! in_array( $post_type, self::POST_TYPES, true ) ) {
			$post_type = 'page';
		}
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			$status = 'draft';
		}
		$postarr = array(
			'post_type'    => $post_type,
			'post_status'  => $status,
			'post_title'   => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'post_content' => BlockTree::serialize( $check['blocks'] ),
		);
		if ( ! empty( $input['slug'] ) ) {
			$postarr['post_name'] = sanitize_title( (string) $input['slug'] );
		}
		if ( 'page' === $post_type && ! empty( $input['parent'] ) ) {
			$postarr['post_parent'] = absint( $input['parent'] );
		}
		if ( ! empty( $input['template'] ) ) {
			$postarr['page_template'] = sanitize_text_field( (string) $input['template'] );
		}

		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		return array(
			'id'          => $id,
			'post_type'   => $post_type,
			'status'      => get_post_status( $id ),
			'title'       => get_the_title( $id ),
			'edit_url'    => (string) get_edit_post_link( $id, 'raw' ),
			'preview_url' => (string) get_preview_post_link( $id ),
			'url'         => (string) get_permalink( $id ),
			'block_count' => $check['count'],
			'warnings'    => $check['warnings'],
		);
	}
}
