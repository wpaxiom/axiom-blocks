<?php
/**
 * Abilities API registration.
 *
 * Registers the Axiom abilities that let an AI client build pages from Axiom
 * blocks, and boots the MCP server when the MCP Adapter plugin is active.
 * Needs WordPress 6.9 or later and the AI agents switch on the Settings tab;
 * otherwise nothing is registered.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

use AxiomBlocks\Admin\AiAgents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ability registry for Axiom Blocks.
 */
final class Abilities {

	/**
	 * Ability category slug.
	 */
	const CATEGORY = 'axiom-blocks';

	/**
	 * Hook registration into the Abilities API.
	 *
	 * @return void
	 */
	public static function init(): void {
		if ( ! function_exists( 'wp_register_ability' ) || ! AiAgents::is_enabled() ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );

		McpServer::init();
	}

	/**
	 * Register the Axiom ability category.
	 *
	 * @return void
	 */
	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Axiom Blocks', 'axiom-blocks' ),
				'description' => __( 'Build pages from Axiom Blocks: block catalog, schemas, site design context, validation, media upload and drafts.', 'axiom-blocks' ),
			)
		);
	}

	/**
	 * Register every Axiom ability.
	 *
	 * @return void
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::all() as $name => $args ) {
			$args['category'] = self::CATEGORY;
			wp_register_ability( $name, $args );
		}
	}

	/**
	 * Every ability definition, keyed by ability name.
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		return array_merge(
			Catalog::abilities(),
			DesignContext::abilities(),
			IconSearch::abilities(),
			BlockTree::abilities(),
			Pages::abilities(),
			Media::abilities(),
			Prompts::abilities()
		);
	}

	/**
	 * Ability names of one MCP component type.
	 *
	 * @param string $type `tool`, `resource` or `prompt`.
	 * @return string[]
	 */
	public static function names( string $type ): array {
		$names = array();
		foreach ( self::all() as $name => $args ) {
			if ( ( $args['meta']['mcp']['type'] ?? 'tool' ) === $type ) {
				$names[] = $name;
			}
		}
		return $names;
	}

	/**
	 * Shared ability meta: REST exposure, MCP exposure and annotations.
	 *
	 * @param array  $annotations `readonly`, `destructive` and `idempotent` hints.
	 * @param string $type        MCP component type.
	 * @return array
	 */
	public static function meta( array $annotations, string $type = 'tool' ): array {
		return array(
			'show_in_rest' => true,
			'annotations'  => $annotations,
			'mcp'          => array(
				'public' => true,
				'type'   => $type,
			),
		);
	}

	/**
	 * Annotations for a read-only ability.
	 *
	 * @return array
	 */
	public static function read_only(): array {
		return array(
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		);
	}

	/**
	 * Permission callback for abilities that read or plan content.
	 *
	 * @return bool
	 */
	public static function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}
}
