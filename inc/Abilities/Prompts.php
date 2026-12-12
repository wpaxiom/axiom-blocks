<?php
/**
 * MCP prompts: build-from-design and build-from-brief.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page-building workflow, handed to the client as prompt messages.
 */
final class Prompts {

	/**
	 * Ability definitions.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		$meta = Abilities::meta( Abilities::read_only(), 'prompt' );

		return array(
			'axiom-blocks/build-from-design' => array(
				'label'               => __( 'Build a page from a design', 'axiom-blocks' ),
				'description'         => __( 'Step-by-step instructions for turning a Figma frame, a screenshot or photo, or a live page into a draft built from Axiom Blocks.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'source' => array(
							'type'        => 'string',
							'enum'        => array( 'figma', 'image', 'url' ),
							'description' => __( 'Where the design comes from: figma, image (a screenshot or photo) or url (a live page).', 'axiom-blocks' ),
						),
						'notes'  => array(
							'type'        => 'string',
							'description' => __( 'Anything else to follow, such as the page title or which parts to skip.', 'axiom-blocks' ),
						),
					),
					'required'             => array( 'source' ),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'from_design' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => $meta,
			),
			'axiom-blocks/build-from-brief'  => array(
				'label'               => __( 'Build a page from a brief', 'axiom-blocks' ),
				'description'         => __( 'Step-by-step instructions for designing and building a draft page from a written brief, using Axiom Blocks and the site\'s own palette and fonts.', 'axiom-blocks' ),
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'brief'     => array(
							'type'        => 'string',
							'description' => __( 'What the page is for, who it is for, and what it must say.', 'axiom-blocks' ),
						),
						'page_type' => array(
							'type'        => 'string',
							'description' => __( 'Kind of page, such as landing, about, pricing or contact.', 'axiom-blocks' ),
						),
					),
					'required'             => array( 'brief' ),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'from_brief' ),
				'permission_callback' => array( Abilities::class, 'can_edit' ),
				'meta'                => $meta,
			),
		);
	}

	/**
	 * Execute build-from-design.
	 *
	 * @param array|null $input Prompt arguments.
	 * @return array
	 */
	public static function from_design( $input = null ): array {
		$input  = is_array( $input ) ? $input : array();
		$source = (string) ( $input['source'] ?? 'image' );

		$reading = array(
			'figma' => 'Read the Figma frame with the Figma MCP. Take every size, color, font, spacing and radius from its design context, not from the screenshot. Follow the frame tree: each auto-layout frame is a container, and its direction, padding, gap and alignment become the matching block attributes. Get export links for photos and logos.',
			'image' => 'Read the image from top to bottom and list its sections. For each one, note the background, the text and its hierarchy, the layout (stacked, two columns, a card grid), button styles, corner radius, shadows and spacing. Estimate sizes against a 1440px-wide desktop. Crop photos out of the image only when the user supplies them as separate files or URLs; otherwise ask, or leave a note in the place of each photo.',
			'url'   => 'Open the page and read its sections from top to bottom: backgrounds, text, layout, buttons, radius, shadows, spacing and images. Rebuild the design and its content; do not copy scripts or tracking.',
		);

		$text = "Build a WordPress page with Axiom Blocks that matches the design the user has given you.\n\n"
			. '1. ' . ( $reading[ $source ] ?? $reading['image'] ) . "\n"
			. self::workflow( 2 )
			. self::rules()
			. self::notes( (string) ( $input['notes'] ?? '' ) );

		return self::message( $text );
	}

	/**
	 * Execute build-from-brief.
	 *
	 * @param array|null $input Prompt arguments.
	 * @return array
	 */
	public static function from_brief( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$brief = trim( (string) ( $input['brief'] ?? '' ) );
		$kind  = trim( (string) ( $input['page_type'] ?? '' ) );

		$text = 'Design and build a WordPress ' . ( '' !== $kind ? $kind . ' ' : '' ) . "page with Axiom Blocks from this brief:\n\n"
			. $brief . "\n\n"
			. "1. Plan the sections a page like this needs, top to bottom, and write the real copy for each from the brief. No placeholder text. Where the brief lacks a fact (a price, a phone number, a testimonial), leave it out or mark it clearly for the user to fill in rather than inventing it.\n"
			. self::workflow( 2 )
			. "\nDesign:\n- " . implode( "\n- ", DesignGuide::rules() ) . "\n"
			. self::rules();

		return self::message( $text );
	}

	/**
	 * The shared steps, numbered from $start.
	 *
	 * @param int $start First step number.
	 * @return string
	 */
	private static function workflow( int $start ): string {
		$steps = array(
			'Call get-design-context. Use the palette color when a design color is close to one, and the theme\'s font families when they match; otherwise use the design\'s own hex colors and font names. Note content_size and the page templates.',
			'Call list-blocks and map each section to blocks. Typical choices: axiom-blocks/advanced-section for each full-width band (background, padding, container width; nest sections for inner rows), axiom-blocks/css-grid with axiom-blocks/grid-item for columns and card grids, axiom-blocks/advanced-heading for headings, core/paragraph for body text, axiom-blocks/button-group with axiom-blocks/advanced-button for buttons, axiom-blocks/icon, icon-list and info-box for features, and the content blocks (pricing-table, testimonials, accordion, tabs, counter-group and others) wherever the design has one. Use only blocks with writable=true.',
			'Call get-block-schema for every block in the plan. Set only attributes it lists, with the listed type and allowed values. Leave an attribute out to keep its default.',
			'Upload every image with upload-media and use the id and url it returns. Find icons with search-icons and use the slugs it returns.',
			'Call validate-blocks with the whole tree. Fix every error and run it again until valid is true. Read the warnings and fix what they point at.',
			'Call create-page with a title, and a template from get-design-context when the design needs a full-width or no-title page. It saves a draft. Give the user the edit_url and preview_url, and list every part of the design you could not reproduce and why.',
		);

		$out = '';
		foreach ( $steps as $index => $step ) {
			$out .= ( $start + $index ) . '. ' . $step . "\n";
		}
		return $out;
	}

	/**
	 * Rules that keep the tree valid.
	 *
	 * @return string
	 */
	private static function rules(): string {
		return "\nRules:\n"
			. "- Colors are hex: #RRGGBB, or #RRGGBBAA for transparency.\n"
			. "- Lengths are strings with a unit, such as \"48px\" or \"2rem\", unless the schema says the type is number.\n"
			. "- A section's container width is its layout attribute, for example {\"type\":\"constrained\",\"contentSize\":\"1200px\"}.\n"
			. "- An attribute ending in Tablet (361 to 780 px wide) or Mobile (360 px and below) sets that device's value; without one, the base value applies to every device. Set smaller values for large headings, section padding and side-by-side rows.\n"
			. "- axiom-blocks/css-grid shows 2 columns on tablet and 1 on phones unless columnsTablet or columnsMobile say otherwise. Custom tracks (layoutMode \"custom\", columnTemplate) are space-separated sizes such as \"1fr 604px\"; minmax() is not accepted there.\n"
			. "- Text attributes hold plain text with inline HTML only: strong, em, a, br, span.\n"
			. "- Never invent an attribute. When a detail has no attribute, leave it out and tell the user.\n"
			. "- Blocks with a parent list must sit directly inside one of those blocks.\n";
	}

	/**
	 * The user's extra notes, when there are any.
	 *
	 * @param string $notes Notes.
	 * @return string
	 */
	private static function notes( string $notes ): string {
		$notes = trim( $notes );
		return '' === $notes ? '' : "\nNotes from the user:\n" . $notes . "\n";
	}

	/**
	 * Wrap text as a single user prompt message.
	 *
	 * @param string $text Prompt text.
	 * @return array
	 */
	private static function message( string $text ): array {
		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}
}
