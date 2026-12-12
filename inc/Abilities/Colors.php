<?php
/**
 * Color conversion for block attributes.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts CSS color functions to hex, 8-digit when the color has alpha.
 */
final class Colors {

	/**
	 * Convert one rgb()/rgba()/hsl()/hsla() call to hex.
	 *
	 * @param string $function_name   Function name, lower case.
	 * @param string $args Text between the parentheses.
	 * @return string|null Hex color, or null when the arguments do not parse.
	 */
	public static function to_hex( string $function_name, string $args ): ?string {
		$parts = preg_split( '#[\s,/]+#', trim( $args ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $parts ) || count( $parts ) < 3 || count( $parts ) > 4 ) {
			return null;
		}

		$alpha = isset( $parts[3] ) ? self::fraction( $parts[3] ) : 1.0;
		if ( null === $alpha ) {
			return null;
		}

		if ( 0 === strpos( $function_name, 'rgb' ) ) {
			$rgb = array();
			foreach ( array_slice( $parts, 0, 3 ) as $part ) {
				$channel = self::channel( $part );
				if ( null === $channel ) {
					return null;
				}
				$rgb[] = $channel;
			}
		} else {
			$rgb = self::hsl_to_rgb( $parts[0], $parts[1], $parts[2] );
			if ( null === $rgb ) {
				return null;
			}
		}

		$hex = '#';
		foreach ( $rgb as $channel ) {
			$hex .= sprintf( '%02x', $channel );
		}
		if ( $alpha < 1 ) {
			$hex .= sprintf( '%02x', (int) round( $alpha * 255 ) );
		}
		return $hex;
	}

	/**
	 * Parse an RGB channel: 0 to 255, or a percentage.
	 *
	 * @param string $value Channel text.
	 * @return int|null
	 */
	private static function channel( string $value ): ?int {
		if ( preg_match( '/^(\d+(?:\.\d+)?)%$/', $value, $m ) ) {
			return (int) round( min( 100, (float) $m[1] ) * 2.55 );
		}
		if ( is_numeric( $value ) ) {
			return (int) round( max( 0, min( 255, (float) $value ) ) );
		}
		return null;
	}

	/**
	 * Parse an alpha value: 0 to 1, or a percentage.
	 *
	 * @param string $value Alpha text.
	 * @return float|null
	 */
	private static function fraction( string $value ): ?float {
		if ( preg_match( '/^(\d+(?:\.\d+)?)%$/', $value, $m ) ) {
			return max( 0.0, min( 1.0, (float) $m[1] / 100 ) );
		}
		if ( is_numeric( $value ) ) {
			return max( 0.0, min( 1.0, (float) $value ) );
		}
		return null;
	}

	/**
	 * Convert HSL to RGB channels.
	 *
	 * @param string $h Hue in degrees (deg suffix allowed).
	 * @param string $s Saturation percentage.
	 * @param string $l Lightness percentage.
	 * @return int[]|null
	 */
	private static function hsl_to_rgb( string $h, string $s, string $l ): ?array {
		$h = preg_replace( '/deg$/i', '', $h );
		if ( ! is_numeric( $h ) || ! preg_match( '/^(\d+(?:\.\d+)?)%?$/', $s, $sm ) || ! preg_match( '/^(\d+(?:\.\d+)?)%?$/', $l, $lm ) ) {
			return null;
		}
		$hue        = fmod( fmod( (float) $h, 360 ) + 360, 360 ) / 360;
		$saturation = min( 100, (float) $sm[1] ) / 100;
		$lightness  = min( 100, (float) $lm[1] ) / 100;

		if ( 0.0 === $saturation ) {
			$gray = (int) round( $lightness * 255 );
			return array( $gray, $gray, $gray );
		}

		$q = $lightness < 0.5 ? $lightness * ( 1 + $saturation ) : $lightness + $saturation - $lightness * $saturation;
		$p = 2 * $lightness - $q;

		return array(
			(int) round( self::hue( $p, $q, $hue + 1 / 3 ) * 255 ),
			(int) round( self::hue( $p, $q, $hue ) * 255 ),
			(int) round( self::hue( $p, $q, $hue - 1 / 3 ) * 255 ),
		);
	}

	/**
	 * HSL helper: one channel from the hue.
	 *
	 * @param float $p Lower bound.
	 * @param float $q Upper bound.
	 * @param float $t Hue offset.
	 * @return float
	 */
	private static function hue( float $p, float $q, float $t ): float {
		if ( $t < 0 ) {
			++$t;
		}
		if ( $t > 1 ) {
			--$t;
		}
		if ( $t < 1 / 6 ) {
			return $p + ( $q - $p ) * 6 * $t;
		}
		if ( $t < 1 / 2 ) {
			return $q;
		}
		if ( $t < 2 / 3 ) {
			return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
		}
		return $p;
	}
}
