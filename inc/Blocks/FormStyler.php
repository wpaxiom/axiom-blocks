<?php
/**
 * Form Styler adapters: Contact Form 7, WPForms and Fluent Forms.
 *
 * Each adapter knows whether its plugin is active, how to list that plugin's
 * forms and the shortcode that renders one. The block's stylesheet maps the
 * Styles parts onto each plugin's markup.
 *
 * @package AxiomBlocks\Blocks
 * @since 1.1.2
 */

namespace AxiomBlocks\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, checks and renders forms from the supported form plugins.
 */
final class FormStyler {

	/**
	 * Most forms listed per plugin.
	 */
	const LIMIT = 200;

	/**
	 * Hook the editor stylesheets.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'enqueue_block_assets', array( self::class, 'editor_styles' ) );
	}

	/**
	 * Supported plugins and their names.
	 *
	 * @return array<string, string>
	 */
	public static function plugins(): array {
		return array(
			'cf7'     => 'Contact Form 7',
			'wpforms' => 'WPForms',
			'fluent'  => 'Fluent Forms',
		);
	}

	/**
	 * Whether a supported plugin is active.
	 *
	 * @param string $plugin Adapter key.
	 * @return bool
	 */
	public static function is_active( string $plugin ): bool {
		switch ( $plugin ) {
			case 'cf7':
				return defined( 'WPCF7_VERSION' );
			case 'wpforms':
				return function_exists( 'wpforms' );
			case 'fluent':
				return defined( 'FLUENTFORM_VERSION' ) && function_exists( 'fluentFormApi' );
		}
		return false;
	}

	/**
	 * Published forms of one plugin, newest first.
	 *
	 * @param string $plugin Adapter key.
	 * @return array<int, array{id: int, title: string}>
	 */
	public static function forms( string $plugin ): array {
		if ( ! self::is_active( $plugin ) ) {
			return array();
		}

		if ( 'fluent' === $plugin ) {
			try {
				$result = fluentFormApi( 'forms' )->forms(
					array(
						'status'      => 'published',
						'sort_column' => 'id',
						'sort_by'     => 'DESC',
						'per_page'    => self::LIMIT,
					)
				);
			} catch ( \Throwable $e ) {
				return array();
			}
			$rows = isset( $result['data'] ) && is_array( $result['data'] ) ? $result['data'] : array();
			return array_map(
				static function ( $row ) {
					return array(
						'id'    => (int) $row->id,
						'title' => (string) $row->title,
					);
				},
				$rows
			);
		}

		$posts = get_posts(
			array(
				'post_type'      => 'cf7' === $plugin ? 'wpcf7_contact_form' : 'wpforms',
				'post_status'    => 'publish',
				'posts_per_page' => self::LIMIT,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		return array_map(
			static function ( $post ) {
				return array(
					'id'    => (int) $post->ID,
					'title' => (string) $post->post_title,
				);
			},
			$posts
		);
	}

	/**
	 * Whether a form exists and is published.
	 *
	 * @param string $plugin Adapter key.
	 * @param int    $id     Form ID.
	 * @return bool
	 */
	public static function exists( string $plugin, int $id ): bool {
		if ( $id <= 0 || ! self::is_active( $plugin ) ) {
			return false;
		}
		if ( 'fluent' === $plugin ) {
			try {
				$form = fluentFormApi( 'forms' )->find( $id );
			} catch ( \Throwable $e ) {
				return false;
			}
			return $form && 'published' === $form->status;
		}
		$type = 'cf7' === $plugin ? 'wpcf7_contact_form' : 'wpforms';
		return get_post_type( $id ) === $type && 'publish' === get_post_status( $id );
	}

	/**
	 * Render one form through its plugin's shortcode.
	 *
	 * @param string $plugin     Adapter key.
	 * @param int    $id         Form ID.
	 * @param bool   $show_title WPForms only: print the title and description.
	 * @return string
	 */
	public static function render( string $plugin, int $id, bool $show_title = false ): string {
		if ( ! self::exists( $plugin, $id ) ) {
			return '';
		}
		switch ( $plugin ) {
			case 'cf7':
				return do_shortcode( sprintf( '[contact-form-7 id="%d"]', $id ) );
			case 'wpforms':
				$flag = $show_title ? 'true' : 'false';
				return do_shortcode( sprintf( '[wpforms id="%1$d" title="%2$s" description="%2$s"]', $id, $flag ) );
			case 'fluent':
				return do_shortcode( sprintf( '[fluentform id="%d"]', $id ) );
		}
		return '';
	}

	/**
	 * Typography attribute suffixes and the CSS property each sets.
	 */
	const TYPOGRAPHY = array(
		'FontFamily'     => 'font-family',
		'FontWeight'     => 'font-weight',
		'FontSize'       => 'font-size',
		'LineHeight'     => 'line-height',
		'LetterSpacing'  => 'letter-spacing',
		'TextTransform'  => 'text-transform',
		'TextDecoration' => 'text-decoration',
		'TextAlign'      => 'text-align',
	);

	/**
	 * Margins that place a block-level button, per alignment.
	 */
	const ALIGN = array(
		'left'   => array( '0', 'auto' ),
		'center' => array( 'auto', 'auto' ),
		'right'  => array( 'auto', '0' ),
	);

	/**
	 * CSS for one block instance: only the values that are set, so everything
	 * untouched keeps the form plugin's own look. The JS twin is
	 * src/blocks/form-styler/css.js; both read rules.json.
	 *
	 * @param array  $attrs  Block attributes.
	 * @param string $plugin Adapter key.
	 * @param string $scope  Selector of this block instance.
	 * @return string
	 */
	public static function css( array $attrs, string $plugin, string $scope ): string {
		$spec    = StyleVars::json( 'form-styler/rules.json' );
		$targets = $spec['targets'][ $plugin ] ?? null;
		if ( ! is_array( $targets ) ) {
			return '';
		}

		$css   = '';
		$media = array(
			'Tablet' => '',
			'Mobile' => '',
		);
		foreach ( $spec['rules'] ?? array() as $rule ) {
			$target = $targets[ $rule['target'] ] ?? '';
			if ( '' === $target ) {
				continue;
			}
			$selector = $scope . ' ' . $targets['scope'] . ' ' . $target . ( $rule['pseudo'] ?? '' );
			$decls    = self::declarations(
				$rule,
				$plugin,
				static function ( $key ) use ( $attrs ) {
					return $attrs[ $key ] ?? '';
				}
			);
			if ( $decls ) {
				$css .= $selector . '{' . implode( ';', $decls ) . '}';
			}
			foreach ( $rule['responsive'] ?? array() as $key ) {
				foreach ( array_keys( $media ) as $device ) {
					$decls = self::declarations(
						$rule,
						$plugin,
						static function ( $name ) use ( $attrs, $key, $device ) {
							return $name === $key ? ( $attrs[ $key . $device ] ?? '' ) : '';
						}
					);
					if ( $decls ) {
						$media[ $device ] .= $selector . '{' . implode( ';', $decls ) . '}';
					}
				}
			}
		}
		if ( '' !== $media['Tablet'] ) {
			$css .= '@media (max-width:' . Responsive::TABLET_MAX . 'px){' . $media['Tablet'] . '}';
		}
		if ( '' !== $media['Mobile'] ) {
			$css .= '@media (max-width:' . Responsive::MOBILE_MAX . 'px){' . $media['Mobile'] . '}';
		}
		return $css;
	}

	/**
	 * Declarations of one rule, from a value getter.
	 *
	 * @param array    $rule   Rule from rules.json.
	 * @param string   $plugin Adapter key.
	 * @param callable $get    Attribute name to value.
	 * @return string[]
	 */
	private static function declarations( array $rule, string $plugin, callable $get ): array {
		$out = array();
		$add = static function ( string $prop, $value ) use ( &$out ) {
			$value = self::clean( $value );
			if ( '' !== $value ) {
				$out[] = $prop . ':' . $value;
			}
		};

		foreach ( $rule['color'] ?? array() as $key => $prop ) {
			$add( $prop, $get( $key ) );
		}
		if ( ! empty( $rule['typography'] ) ) {
			foreach ( self::TYPOGRAPHY as $suffix => $prop ) {
				$add( $prop, $get( $rule['typography'] . $suffix ) );
			}
		}
		if ( ! empty( $rule['edge'] ) ) {
			$p     = $rule['edge'];
			$width = false;
			foreach ( array( 'Top', 'Right', 'Bottom', 'Left' ) as $side ) {
				$value = $get( $p . 'Border' . $side . 'Width' );
				$width = $width || '' !== $value;
				$add( 'border-' . strtolower( $side ) . '-width', $value );
			}
			$style = $get( $p . 'BorderStyle' );
			$add( 'border-style', '' === $style && $width ? 'solid' : $style );
			$add( 'border-color', $get( $p . 'BorderColor' ) );
		}
		if ( ! empty( $rule['radius'] ) ) {
			$p = $rule['radius'];
			foreach ( array( 'TopLeft', 'TopRight', 'BottomRight', 'BottomLeft' ) as $corner ) {
				$add( 'border-' . strtolower( (string) preg_replace( '/([a-z])([A-Z])/', '$1-$2', $corner ) ) . '-radius', $get( $p . 'Radius' . $corner ) );
			}
		}
		if ( ! empty( $rule['pad'] ) ) {
			$p = $rule['pad'];
			foreach ( array( 'Top', 'Right', 'Bottom', 'Left' ) as $side ) {
				$add( 'padding-' . strtolower( $side ), $get( $p . 'Padding' . $side ) );
			}
		}
		$decls = array_merge( $rule['decls'] ?? array(), $rule[ $plugin ] ?? array() );
		foreach ( $decls as $key => $templates ) {
			$value = self::clean( $get( $key ) );
			if ( '' === $value ) {
				continue;
			}
			foreach ( (array) $templates as $template ) {
				$out[] = str_replace( '{v}', $value, (string) $template );
			}
		}
		if ( ! empty( $rule['align'] ) ) {
			$align = (string) $get( $rule['align'] );
			if ( isset( self::ALIGN[ $align ] ) ) {
				$out[] = 'display:block';
				$out[] = 'margin-left:' . self::ALIGN[ $align ][0];
				$out[] = 'margin-right:' . self::ALIGN[ $align ][1];
			}
		}
		return $out;
	}

	/**
	 * A value safe to print inside a style element, or '' when it is not.
	 *
	 * @param mixed $value Attribute value.
	 * @return string
	 */
	public static function clean( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value || preg_match( '/[;{}<>\x5c]|url\s*\(|expression|@import|\/\*/i', $value ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Load each active form plugin's own stylesheet in the editor, so the canvas
	 * preview looks like the page.
	 *
	 * @return void
	 */
	public static function editor_styles(): void {
		if ( ! is_admin() ) {
			return;
		}
		$sheets = array();
		if ( defined( 'WPCF7_PLUGIN_URL' ) ) {
			$sheets['cf7'] = array( WPCF7_PLUGIN_URL . '/includes/css/styles.css', defined( 'WPCF7_VERSION' ) ? WPCF7_VERSION : false );
		}
		if ( defined( 'WPFORMS_PLUGIN_URL' ) ) {
			$sheets['wpforms'] = array( WPFORMS_PLUGIN_URL . 'assets/css/frontend/modern/wpforms-full.min.css', defined( 'WPFORMS_VERSION' ) ? WPFORMS_VERSION : false );
		}
		if ( defined( 'FLUENTFORM_DIR_PATH' ) ) {
			$main               = FLUENTFORM_DIR_PATH . 'fluentform.php';
			$version            = defined( 'FLUENTFORM_VERSION' ) ? FLUENTFORM_VERSION : false;
			$sheets['fluent']   = array( plugins_url( 'assets/css/fluent-forms-public.css', $main ), $version );
			$sheets['fluent-d'] = array( plugins_url( 'assets/css/fluentform-public-default.css', $main ), $version );
		}
		foreach ( $sheets as $key => $sheet ) {
			wp_enqueue_style( 'axiom-blocks-fs-' . $key, $sheet[0], array(), $sheet[1] );
		}
	}
}
