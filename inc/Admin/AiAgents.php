<?php
/**
 * The AI agents switch on the Settings tab.
 *
 * Off by default. While it is off, no ability is registered and the MCP server
 * does not exist. Kept apart from the general settings so that "Reset defaults"
 * cannot disconnect an agent.
 *
 * @package AxiomBlocks\Admin
 * @since 1.1.1
 */

namespace AxiomBlocks\Admin;

use AxiomBlocks\Abilities\McpServer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI agents setting and the state its dashboard card shows.
 */
final class AiAgents {

	const OPTION_KEY = 'axiom_blocks_ai_agents';

	const ADAPTER = 'mcp-adapter/mcp-adapter.php';

	/**
	 * Whether AI agents may connect.
	 *
	 * @return bool
	 */
	public static function is_enabled(): bool {
		return (bool) get_option( self::OPTION_KEY, false );
	}

	/**
	 * Turn the switch on or off.
	 *
	 * @param bool $enabled New value.
	 * @return void
	 */
	public static function set_enabled( bool $enabled ): void {
		update_option( self::OPTION_KEY, $enabled ? 1 : 0 );
	}

	/**
	 * Everything the dashboard card needs.
	 *
	 * @return array
	 */
	public static function state(): array {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$adapter    = 'missing';
		$can_manage = current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' );
		if ( file_exists( WP_PLUGIN_DIR . '/' . self::ADAPTER ) ) {
			$adapter    = is_plugin_active( self::ADAPTER ) ? 'active' : 'inactive';
			$can_manage = current_user_can( 'activate_plugin', self::ADAPTER );
		}

		return array(
			'supported'  => function_exists( 'wp_register_ability' ),
			'enabled'    => self::is_enabled(),
			'adapter'    => $adapter,
			'canManage'  => $can_manage,
			'serverUrl'  => rest_url( McpServer::REST_NAMESPACE . '/' . McpServer::REST_ROUTE ),
			'passwords'  => wp_is_application_passwords_available_for_user( wp_get_current_user() ),
			'profileUrl' => admin_url( 'profile.php#application-passwords-section' ),
		);
	}
}
