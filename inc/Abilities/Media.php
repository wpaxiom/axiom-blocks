<?php
/**
 * The upload-media ability.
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
 * Adds an image to the Media Library from a URL or base64 data.
 */
final class Media {

	/**
	 * Largest accepted image, in bytes.
	 */
	const MAX_BYTES = 10485760;

	/**
	 * Accepted image types.
	 */
	const MIME_TYPES = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/svg+xml' );

	/**
	 * Extension for an image whose name has none, by sniffed type.
	 */
	const EXTENSIONS = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/gif'  => 'gif',
		'image/webp' => 'webp',
		'image/avif' => 'avif',
	);

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			'axiom-blocks/upload-media' => array(
				'label'               => __( 'Upload an image', 'axiom-blocks' ),
				'description'         => __( 'Add an image to the Media Library from a public URL (such as a Figma export link) or from base64 data, and return its attachment id and url for image attributes. JPEG, PNG, GIF, WebP and AVIF, up to 10 MB; SVG only when the site already allows SVG uploads.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'url'      => array(
							'type'        => 'string',
							'format'      => 'uri',
							'description' => __( 'Public http(s) URL of the image. Use either url or data.', 'axiom-blocks' ),
						),
						'data'     => array(
							'type'        => 'string',
							'description' => __( 'Base64 image data, with or without a data: URI prefix. Needs filename.', 'axiom-blocks' ),
						),
						'filename' => array(
							'type'        => 'string',
							'description' => __( 'File name with extension, such as hero.jpg.', 'axiom-blocks' ),
						),
						'alt'      => array( 'type' => 'string' ),
						'title'    => array( 'type' => 'string' ),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'upload' ),
				'permission_callback' => array( __CLASS__, 'can_upload' ),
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
	 * Permission: upload files.
	 *
	 * @return bool
	 */
	public static function can_upload(): bool {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Execute upload-media.
	 *
	 * @param array|null $input Ability input.
	 * @return array|WP_Error
	 */
	public static function upload( $input = null ) {
		$input = is_array( $input ) ? $input : array();

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		if ( ! empty( $input['url'] ) ) {
			$url      = esc_url_raw( (string) $input['url'], array( 'http', 'https' ) );
			$filename = ! empty( $input['filename'] ) ? (string) $input['filename'] : wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
			$tmp      = '' === $url ? new WP_Error( 'axiom_blocks_bad_url', __( 'The url must be a public http or https address.', 'axiom-blocks' ) ) : download_url( $url, 30 );
		} elseif ( ! empty( $input['data'] ) ) {
			$filename = (string) ( $input['filename'] ?? '' );
			$tmp      = self::write_base64( (string) $input['data'], $filename );
		} else {
			return new WP_Error( 'axiom_blocks_no_image', __( 'Pass either url or data.', 'axiom-blocks' ) );
		}

		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}

		$filename = sanitize_file_name( $filename );
		$checked  = self::check_file( $tmp, $filename );
		if ( is_wp_error( $checked ) ) {
			wp_delete_file( $tmp );
			return $checked;
		}

		$post_data = array();
		if ( ! empty( $input['title'] ) ) {
			$post_data['post_title'] = sanitize_text_field( (string) $input['title'] );
		}
		$id = media_handle_sideload(
			array(
				'name'     => $checked,
				'tmp_name' => $tmp,
			),
			0,
			null,
			$post_data
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return $id;
		}

		if ( isset( $input['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt'] ) );
		}

		$meta = wp_get_attachment_metadata( $id );
		return array(
			'id'     => $id,
			'url'    => (string) wp_get_attachment_url( $id ),
			'width'  => (int) ( $meta['width'] ?? 0 ),
			'height' => (int) ( $meta['height'] ?? 0 ),
			'mime'   => (string) get_post_mime_type( $id ),
			'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	/**
	 * Decode base64 data into a temporary file.
	 *
	 * @param string $data     Base64 data, optionally a data: URI.
	 * @param string $filename Target file name.
	 * @return string|WP_Error Temporary file path.
	 */
	private static function write_base64( string $data, string $filename ) {
		if ( '' === $filename ) {
			return new WP_Error( 'axiom_blocks_no_filename', __( 'Uploading data needs a filename with an extension.', 'axiom-blocks' ) );
		}
		$data = preg_replace( '#^data:[^;,]+;base64,#', '', trim( $data ) );
		if ( strlen( $data ) > self::MAX_BYTES * 4 / 3 + 4 ) {
			return self::too_large();
		}
		$bytes = base64_decode( (string) $data, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decodes an uploaded image, not code.
		if ( false === $bytes || '' === $bytes ) {
			return new WP_Error( 'axiom_blocks_bad_data', __( 'The data is not valid base64.', 'axiom-blocks' ) );
		}
		$tmp = wp_tempnam( $filename );
		if ( ! $tmp || false === file_put_contents( $tmp, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writes a temporary upload file before media_handle_sideload moves it.
			return new WP_Error( 'axiom_blocks_tmp_failed', __( 'Could not write a temporary file.', 'axiom-blocks' ) );
		}
		return $tmp;
	}

	/**
	 * Check size and real image type, and fix the extension to match.
	 *
	 * @param string $tmp      Temporary file path.
	 * @param string $filename Requested file name.
	 * @return string|WP_Error File name to use.
	 */
	private static function check_file( string $tmp, string $filename ) {
		if ( filesize( $tmp ) > self::MAX_BYTES ) {
			return self::too_large();
		}
		$sniffed = wp_get_image_mime( $tmp );
		if ( $sniffed && isset( self::EXTENSIONS[ $sniffed ] ) && '' === pathinfo( $filename, PATHINFO_EXTENSION ) ) {
			$filename = ( '' !== $filename ? $filename : 'image' ) . '.' . self::EXTENSIONS[ $sniffed ];
		}
		$type = wp_check_filetype_and_ext( $tmp, $filename );
		$mime = $type['type'] ? $type['type'] : '';
		if ( ! $mime || ! in_array( $mime, self::MIME_TYPES, true ) || ! in_array( $mime, get_allowed_mime_types(), true ) ) {
			return new WP_Error( 'axiom_blocks_not_image', __( 'The file is not an image type this site accepts.', 'axiom-blocks' ) );
		}
		if ( ! empty( $type['proper_filename'] ) ) {
			return $type['proper_filename'];
		}
		return '' !== $filename ? $filename : 'image.' . $type['ext'];
	}

	/**
	 * Error for files over the size limit.
	 *
	 * @return WP_Error
	 */
	private static function too_large(): WP_Error {
		return new WP_Error( 'axiom_blocks_too_large', __( 'The image is larger than 10 MB.', 'axiom-blocks' ) );
	}
}
