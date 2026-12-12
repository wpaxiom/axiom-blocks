<?php
/**
 * Style attributes to CSS custom properties, from a block's vars.json.
 *
 * The JS twin is src/components/styleVars.js. Both read the same file, so the
 * canvas and the page cannot drift.
 *
 * @package AxiomBlocks\Blocks
 * @since 1.1.1
 */

namespace AxiomBlocks\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds "--var: value" declarations for a block's wrapper.
 */
final class StyleVars {

	/**
	 * Decoded build files, keyed by path.
	 *
	 * @var array<string, array>
	 */
	private static $files = array();

	/**
	 * Read a block's JSON file from build/blocks/.
	 *
	 * @param string $path File path relative to build/blocks/.
	 * @return array
	 */
	public static function json( string $path ): array {
		if ( ! isset( self::$files[ $path ] ) ) {
			$file                 = AXIOM_BLOCKS_PLUGIN_DIR . 'build/blocks/' . $path;
			$data                 = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
			self::$files[ $path ] = is_array( $data ) ? $data : array();
		}
		return self::$files[ $path ];
	}

	/**
	 * CSS declarations for a block.
	 *
	 * @param string $block Block folder under build/blocks/, holding vars.json.
	 * @param array  $attrs Block attributes.
	 * @return string[]
	 */
	public static function declarations( string $block, array $attrs ): array {
		$spec   = self::json( $block . '/vars.json' );
		$prefix = (string) ( $spec['prefix'] ?? '' );
		$out    = array();

		foreach ( $spec['vars'] ?? array() as $key ) {
			$value = $attrs[ $key ] ?? '';
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$out[] = self::name( $prefix, $key ) . ': ' . $value;
			}
		}

		foreach ( $spec['backgrounds'] ?? array() as $part ) {
			$var   = self::name( $prefix, $part );
			$value = Background::value( $attrs, $part, $part . 'BgColor' );
			if ( '' !== $value ) {
				$out[] = $var . '-bg: ' . $value;
			}
			$out = array_merge( $out, Background::layer_vars( $attrs, $part, substr( $var, 2 ) ) );
		}

		return $out;
	}

	/**
	 * Variable name for an attribute. "border" is shortened because core styles
	 * any element whose style attribute contains names such as "border-width".
	 *
	 * @param string $prefix Variable prefix.
	 * @param string $attr   Attribute name.
	 * @return string
	 */
	private static function name( string $prefix, string $attr ): string {
		$kebab = strtolower( (string) preg_replace( '/[A-Z]/', '-$0', $attr ) );
		return $prefix . '-' . preg_replace( '/border/', 'bd', $kebab, 1 );
	}
}
