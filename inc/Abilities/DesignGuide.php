<?php
/**
 * Design guide for AI clients.
 *
 * Returned by list-blocks, which every client calls before planning a page, and
 * repeated in the prompts. Clients that never load a prompt still get it.
 *
 * @package AxiomBlocks\Abilities
 * @since 1.1.1
 */

namespace AxiomBlocks\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How to make a page look designed, in terms of the blocks' own attributes.
 */
final class DesignGuide {

	/**
	 * The rules, one per line.
	 *
	 * @return string[]
	 */
	public static function rules(): array {
		return array(
			'These rules apply when the user gives no finished design to copy. Anything the user asks for wins over them.',
			'Choose the look before the blocks: one dark color, one light background, one accent for buttons and icons, and one deeper color for a feature band. Take them from the brand or from the photos. Pair a display font for headings with the site\'s body font when get-design-context lists more than one family (headingFontFamily takes its value).',
			'Hero: axiom-blocks/advanced-section with align "full", minHeight "720px" to "800px", and verticalAlign "center". With a photo at least 1600px wide, set bgType "image", bgImage {"id":1,"url":"..."}, bgOverlayType "gradient", bgOverlayGradAngle 90, bgOverlayGradFrom the dark color with F2 alpha, bgOverlayGradTo the same color with 26 alpha, and bgOverlayOpacity 100, then put white left-aligned text on the dark side. Without a large photo, use a split hero: text beside a smaller photo on a solid or gradient background.',
			'Hero text: one h1 of 72 to 96px, headingLineHeight "1", headingLetterSpacing "-0.02em" and a headingMaxWidth that breaks it into two or three lines; one sentence of 20px; then a button-group with one filled button and one outline button.',
			'Short facts such as time, place and price look best as a 4-column css-grid at the bottom of the hero, each an advanced-heading with a small label above a larger value.',
			'Give every section align "full" and layout {"type":"constrained","contentSize":"1180px"}, with 96 to 128px of padding above and below (64 to 72px on mobile) and 24px at the sides. A nested advanced-section needs its own layout contentSize and minHeight "0px", or its content shrinks to the theme\'s width.',
			'Leave horizontalAlign out on sections: it moves the content column to the edge of the screen. Text alignment belongs on each heading and button group.',
			'Change the background from band to band: light, then a photo or deep color, then light again. Finish with a dark band that repeats the main action.',
			'Change the layout from section to section: a row of photo cards, a photo beside text, a heading on the left with an accordion on the right (css-grid layoutMode "custom", columnTemplate "1fr 2fr", columnTemplateTablet and columnTemplateMobile "1fr"). Avoid two card grids in a row and rows of plain text columns.',
			'A photo across the top of a page is always the hero above, never a core/image block. core/image belongs inside a grid item or a narrow column.',
			'Use the photos. For a photo with rounded corners, use an advanced-section with bgType "image", minHeight "300px" to "440px", every radius "20px" and all padding "0px". Show a photo no wider than its own pixel width.',
			'Type sizes: section headings 48 to 64px, card headings 26 to 30px, body text 17 to 20px, with smaller Tablet and Mobile values for anything over 40px. For body text with its own size or color, use an advanced-heading with tagName "p".',
			'Keep one button shape and one corner radius for the whole page. Text needs a contrast of at least 4.5 to 1 against its background.',
			'Sections cut off anything that overlaps their edge, so do not pull cards over a section with negative margins.',
		);
	}
}
