<?php
/**
 * Testimonials slider: scroll-snap track with previous and next buttons.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$items = array_filter( (array) ( $instance['testimonials'] ?? array() ), fn( $t ) => ! empty( $t['quote'] ) );
if ( ! $items ) {
	return;
}
?>
<section class="slider testimonials js-slider">
	<div class="slider__head">
		<?php if ( ! empty( $instance['title'] ) ) : ?>
			<h3 class="widget-title"><?php echo esc_html( $instance['title'] ); ?></h3>
		<?php endif; ?>
		<div class="slider__nav">
			<button type="button" class="slider__btn js-slider-prev" aria-label="<?php esc_attr_e( 'Previous testimonials', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<button type="button" class="slider__btn js-slider-next" aria-label="<?php esc_attr_e( 'Next testimonials', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
	</div>
	<div class="slider__track js-slider-track" tabindex="0" aria-label="<?php esc_attr_e( 'Testimonials', 'advanced-plumbing' ); ?>">
		<?php foreach ( $items as $t ) : ?>
			<blockquote class="testimonial">
				<div class="testimonial__quote"><?php echo wp_kses_post( wpautop( $t['quote'] ) ); ?></div>
				<?php if ( ! empty( $t['author'] ) ) : ?>
					<cite class="testimonial__author"><?php echo esc_html( $t['author'] ); ?></cite>
				<?php endif; ?>
			</blockquote>
		<?php endforeach; ?>
	</div>
</section>
