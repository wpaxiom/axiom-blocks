<?php
/**
 * Team Member frontend render (one card).
 *
 * @package AxiomBlocks
 * @var array    $attributes
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use AxiomBlocks\Blocks\AllowedHtml;
use AxiomBlocks\Blocks\Icons;
use AxiomBlocks\Blocks\ProfileLinks;

$axiom_blocks_a       = $attributes ?? array();
$axiom_blocks_context = static function ( string $key, $fallback ) use ( $block ) {
	return $block->context[ 'axiom-blocks/team' . $key ] ?? $fallback;
};

$axiom_blocks_name  = trim( (string) ( $axiom_blocks_a['name'] ?? '' ) );
$axiom_blocks_plain = trim( wp_strip_all_tags( $axiom_blocks_name ) );
$axiom_blocks_photo = (string) ( $axiom_blocks_a['photoUrl'] ?? '' );
if ( '' === $axiom_blocks_plain && '' === $axiom_blocks_photo ) {
	return;
}

$axiom_blocks_url    = (string) ( $axiom_blocks_a['linkUrl'] ?? '' );
$axiom_blocks_target = ! empty( $axiom_blocks_a['linkNewTab'] );
$axiom_blocks_full   = trim( (string) ( $axiom_blocks_a['fullBio'] ?? '' ) );
$axiom_blocks_links  = ProfileLinks::resolve( $axiom_blocks_a['links'] ?? array() );

// ── Photo or initials ──────────────────────────────────────────────────────
$axiom_blocks_alt   = trim( (string) ( $axiom_blocks_a['photoAlt'] ?? '' ) );
$axiom_blocks_alt   = '' !== $axiom_blocks_alt ? $axiom_blocks_alt : $axiom_blocks_plain;
$axiom_blocks_focus = (string) ( $axiom_blocks_a['photoFocus'] ?? '' );
$axiom_blocks_focus = preg_match( '/^\d{1,3}% \d{1,3}%$/', $axiom_blocks_focus ) ? 'object-position: ' . $axiom_blocks_focus : '';

$axiom_blocks_image = '';
if ( '' !== $axiom_blocks_photo ) {
	$axiom_blocks_image = wp_get_attachment_image(
		(int) ( $axiom_blocks_a['photoId'] ?? 0 ),
		'medium_large',
		false,
		array(
			'alt'   => $axiom_blocks_alt,
			'style' => $axiom_blocks_focus,
		)
	);
	if ( '' === $axiom_blocks_image ) {
		$axiom_blocks_image = sprintf(
			'<img src="%1$s" alt="%2$s" style="%3$s" loading="lazy" decoding="async" />',
			esc_url( $axiom_blocks_photo ),
			esc_attr( $axiom_blocks_alt ),
			esc_attr( $axiom_blocks_focus )
		);
	}
} else {
	preg_match_all( '/(?:^|\s)(\S)/u', $axiom_blocks_plain, $axiom_blocks_match );
	$axiom_blocks_image = sprintf(
		'<span class="ab-team__initials" aria-hidden="true" style="--ab-team-hue: %1$d">%2$s</span>',
		array_sum( unpack( 'C*', $axiom_blocks_plain ) ) * 47 % 360,
		esc_html( implode( '', array_slice( $axiom_blocks_match[1], 0, 2 ) ) )
	);
}
if ( '' !== $axiom_blocks_url ) {
	$axiom_blocks_image = sprintf(
		'<a href="%1$s"%2$s tabindex="-1" aria-hidden="true">%3$s</a>',
		esc_url( $axiom_blocks_url ),
		$axiom_blocks_target ? ' target="_blank" rel="noopener"' : '',
		$axiom_blocks_image
	);
}

// ── Links ──────────────────────────────────────────────────────────────────
$axiom_blocks_list = '';
if ( $axiom_blocks_links && $axiom_blocks_context( 'ShowLinks', true ) ) {
	foreach ( $axiom_blocks_links as $axiom_blocks_link ) {
		$axiom_blocks_list .= sprintf(
			'<li><a href="%1$s"%2$s%3$s aria-label="%4$s">%5$s</a></li>',
			esc_url( $axiom_blocks_link['url'], array( 'http', 'https', 'mailto', 'tel' ) ),
			0 === strpos( $axiom_blocks_link['url'], 'http' ) ? ' target="_blank" rel="noopener"' : '',
			'' !== $axiom_blocks_link['color'] ? ' style="--ab-team-brand: ' . esc_attr( $axiom_blocks_link['color'] ) . '"' : '',
			// translators: 1: person's name, 2: site name, for example LinkedIn.
			esc_attr( sprintf( __( '%1$s: %2$s', 'axiom-blocks' ), $axiom_blocks_plain, $axiom_blocks_link['label'] ) ),
			wp_kses( Icons::get( $axiom_blocks_link['icon'] ), AllowedHtml::svg() )
		);
	}
	$axiom_blocks_list = '<ul class="ab-team__links">' . $axiom_blocks_list . '</ul>';
}
$axiom_blocks_on_photo = 'photo' === $axiom_blocks_context( 'LinksPosition', 'below' );

// ── Card ───────────────────────────────────────────────────────────────────
$axiom_blocks_tag = (string) $axiom_blocks_context( 'NameTag', 'h3' );
$axiom_blocks_tag = in_array( $axiom_blocks_tag, array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ), true ) ? $axiom_blocks_tag : 'h3';
$axiom_blocks_id  = wp_unique_id( 'ab-team-bio-' );

$axiom_blocks_supports = WP_Block_Supports::get_instance()->apply_block_supports();
$axiom_blocks_classes  = array_filter( array( 'ab-team__card', $axiom_blocks_a['className'] ?? '', $axiom_blocks_supports['class'] ?? '' ) );

$axiom_blocks_more = trim( (string) $axiom_blocks_context( 'MoreText', '' ) );
$axiom_blocks_more = '' !== $axiom_blocks_more ? $axiom_blocks_more : __( 'Read more', 'axiom-blocks' );
?>
<div class="<?php echo esc_attr( implode( ' ', $axiom_blocks_classes ) ); ?>">
	<div class="ab-team__photo">
		<?php
		echo $axiom_blocks_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image HTML or markup escaped above.
		if ( $axiom_blocks_on_photo ) {
			echo $axiom_blocks_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		?>
	</div>
	<div class="ab-team__body">
		<?php if ( '' !== $axiom_blocks_plain ) : ?>
			<<?php echo tag_escape( $axiom_blocks_tag ); ?> class="ab-team__name">
				<?php if ( '' !== $axiom_blocks_url ) : ?>
					<a href="<?php echo esc_url( $axiom_blocks_url ); ?>"<?php echo $axiom_blocks_target ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo wp_kses_post( $axiom_blocks_name ); ?></a>
				<?php else : ?>
					<?php echo wp_kses_post( $axiom_blocks_name ); ?>
				<?php endif; ?>
			</<?php echo tag_escape( $axiom_blocks_tag ); ?>>
		<?php endif; ?>
		<?php if ( ! empty( $axiom_blocks_a['role'] ) && $axiom_blocks_context( 'ShowRole', true ) ) : ?>
			<p class="ab-team__role"><?php echo wp_kses_post( $axiom_blocks_a['role'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $axiom_blocks_a['caption'] ) && $axiom_blocks_context( 'ShowCaption', false ) ) : ?>
			<p class="ab-team__caption"><?php echo wp_kses_post( $axiom_blocks_a['caption'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $axiom_blocks_a['bio'] ) && $axiom_blocks_context( 'ShowBio', true ) ) : ?>
			<p class="ab-team__bio"><?php echo wp_kses_post( $axiom_blocks_a['bio'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $axiom_blocks_full ) : ?>
			<button type="button" class="ab-team__more" popovertarget="<?php echo esc_attr( $axiom_blocks_id ); ?>"><?php echo esc_html( $axiom_blocks_more ); ?><span class="screen-reader-text"> <?php echo esc_html( $axiom_blocks_plain ); ?></span></button>
		<?php endif; ?>
		<?php if ( $axiom_blocks_context( 'ShowDivider', false ) ) : ?>
			<span class="ab-team__divider" aria-hidden="true"></span>
		<?php endif; ?>
		<?php
		if ( ! $axiom_blocks_on_photo ) {
			echo $axiom_blocks_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		?>
	</div>
	<?php if ( '' !== $axiom_blocks_full ) : ?>
		<div class="ab-team__popup" id="<?php echo esc_attr( $axiom_blocks_id ); ?>" popover role="dialog" aria-label="<?php echo esc_attr( $axiom_blocks_plain ); ?>">
			<button type="button" class="ab-team__close" popovertarget="<?php echo esc_attr( $axiom_blocks_id ); ?>" popovertargetaction="hide" aria-label="<?php esc_attr_e( 'Close', 'axiom-blocks' ); ?>">&times;</button>
			<p class="ab-team__name"><?php echo esc_html( $axiom_blocks_plain ); ?></p>
			<?php if ( ! empty( $axiom_blocks_a['role'] ) ) : ?>
				<p class="ab-team__role"><?php echo wp_kses_post( $axiom_blocks_a['role'] ); ?></p>
			<?php endif; ?>
			<?php echo wp_kses_post( wpautop( esc_html( $axiom_blocks_full ) ) ); ?>
			<?php if ( $axiom_blocks_links ) : ?>
				<ul class="ab-team__contact">
					<?php foreach ( $axiom_blocks_links as $axiom_blocks_link ) : ?>
						<li><a href="<?php echo esc_url( $axiom_blocks_link['url'], array( 'http', 'https', 'mailto', 'tel' ) ); ?>"><?php echo wp_kses( Icons::get( $axiom_blocks_link['icon'] ), AllowedHtml::svg() ); ?><?php echo esc_html( $axiom_blocks_link['text'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
