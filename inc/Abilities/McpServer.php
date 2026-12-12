<?php
/**
 * The Axiom Blocks MCP server.
 *
 * Created on `mcp_adapter_init`, which fires only when the MCP Adapter plugin
 * is active. Endpoint: /wp-json/axiom-blocks/mcp. Every ability is also public
 * on the adapter's default server.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the `axiom-blocks` MCP server.
 */
final class McpServer {

	/**
	 * Server ID, also used by `wp mcp-adapter serve --server=axiom-blocks`.
	 */
	const ID = 'axiom-blocks';

	/**
	 * REST namespace of the HTTP endpoint.
	 */
	const REST_NAMESPACE = 'axiom-blocks';

	/**
	 * REST route of the HTTP endpoint.
	 */
	const REST_ROUTE = 'mcp';

	/**
	 * Hook the server into the adapter.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'mcp_adapter_init', array( __CLASS__, 'create' ) );
	}

	/**
	 * Create the server.
	 *
	 * @param object $adapter The MCP adapter instance.
	 * @return void
	 */
	public static function create( $adapter ): void {
		$transport = 'WP\MCP\Transport\HttpTransport';
		$errors    = 'WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler';
		$observer  = 'WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler';

		if ( ! is_object( $adapter ) || ! method_exists( $adapter, 'create_server' ) || ! class_exists( $transport ) ) {
			return;
		}

		$adapter->create_server(
			self::ID,
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			__( 'Axiom Blocks', 'axiom-blocks' ),
			__( 'Build WordPress pages from Axiom Blocks and a short list of core blocks, from a design, a photo or a brief. Read the block catalog, block schemas and the site design context, validate a block tree, upload images and save it as a draft.', 'axiom-blocks' ),
			AXIOM_BLOCKS_VERSION,
			array( $transport ),
			class_exists( $errors ) ? $errors : null,
			class_exists( $observer ) ? $observer : null,
			Abilities::names( 'tool' ),
			array(),
			Abilities::names( 'prompt' )
		);
	}
}
