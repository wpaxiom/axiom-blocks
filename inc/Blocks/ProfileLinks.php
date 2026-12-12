<?php
/**
 * Profile links for Team Members.
 *
 * The site catalog (links.json) is the same file the editor script imports.
 *
 * @package AxiomBlocks\Blocks
 * @since 1.1.1
 */

namespace AxiomBlocks\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns a saved link into an address, an icon and a name.
 */
final class ProfileLinks {

	/**
	 * Resolve saved links, dropping any without a usable address.
	 *
	 * @param mixed $links Saved `links` attribute.
	 * @return array<int, array{url: string, icon: string, label: string, color: string, text: string}>
	 */
	public static function resolve( $links ): array {
		$out = array();
		foreach ( is_array( $links ) ? $links : array() as $link ) {
			$url = is_array( $link ) && is_string( $link['url'] ?? null ) ? esc_url_raw( trim( $link['url'] ), array( 'http', 'https', 'mailto', 'tel' ) ) : '';
			if ( '' === $url ) {
				continue;
			}
			$site  = self::site( $url );
			$label = is_string( $link['label'] ?? null ) ? trim( $link['label'] ) : '';
			$icon  = is_string( $link['icon'] ?? null ) ? $link['icon'] : '';
			$out[] = array(
				'url'   => $url,
				'icon'  => '' !== $icon ? $icon : $site['icon'],
				'label' => '' !== $label ? $label : $site['label'],
				'color' => $site['color'],
				'text'  => preg_match( '/^(?:mailto|tel):([^?]+)/', $url, $match ) ? rawurldecode( $match[1] ) : ( '' !== $label ? $label : $site['label'] ),
			);
		}
		return $out;
	}

	/**
	 * Catalog entry for an address.
	 *
	 * @param string $url Address.
	 * @return array{label: string, icon: string, color: string}
	 */
	private static function site( string $url ): array {
		$sites  = StyleVars::json( 'team/links.json' );
		$scheme = (string) wp_parse_url( $url, PHP_URL_SCHEME );
		if ( isset( $sites[ $scheme ] ) ) {
			return $sites[ $scheme ];
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		while ( '' !== $host ) {
			if ( isset( $sites[ $host ] ) ) {
				return $sites[ $host ];
			}
			$dot  = strpos( $host, '.' );
			$host = false === $dot ? '' : substr( $host, $dot + 1 );
		}
		return $sites['*'] ?? array(
			'label' => '',
			'icon'  => 'globe',
			'color' => '',
		);
	}
}
