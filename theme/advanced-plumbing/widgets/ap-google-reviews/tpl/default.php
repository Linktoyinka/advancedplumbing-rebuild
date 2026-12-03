<?php
/**
 * Google reviews: summary card and a review slider.
 *
 * @var array     $instance
 * @var WP_Post[] $reviews
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $reviews ) ) {
	return;
}
?>
<section class="reviews slider js-slider">
	<?php if ( ! empty( $instance['title'] ) ) : ?>
		<h3 class="widget-title"><?php echo esc_html( $instance['title'] ); ?></h3>
	<?php endif; ?>
	<div class="reviews__layout">
		<div class="reviews__summary">
			<p class="reviews__g"><?php echo ap_icon( 'google' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Google rating', 'advanced-plumbing' ); ?></p>
			<p class="reviews__score">5.0</p>
			<p class="stars" role="img" aria-label="<?php esc_attr_e( '5 out of 5 stars', 'advanced-plumbing' ); ?>"><?php echo str_repeat( ap_icon( 'star' ), 5 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<p class="reviews__count"><?php echo esc_html( $instance['summary'] ?? '' ); ?></p>
			<?php if ( ! empty( $instance['review_url'] ) ) : ?>
				<a class="btn btn--small" href="<?php echo esc_url( sow_esc_url( $instance['review_url'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Write a review', 'advanced-plumbing' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="reviews__main">
			<div class="slider__track js-slider-track" tabindex="0" aria-label="<?php esc_attr_e( 'Google reviews', 'advanced-plumbing' ); ?>">
				<?php
				foreach ( $reviews as $r ) :
					$rating = (int) get_post_meta( $r->ID, '_ap_rating', true );
					$rating = $rating ? $rating : 5;
					$source = get_post_meta( $r->ID, '_ap_source', true );
					?>
					<article class="review">
						<header class="review__head">
							<span class="review__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $r->post_title, 0, 1 ) ) ); ?></span>
							<span class="review__who"><strong><?php echo esc_html( $r->post_title ); ?></strong><span class="review__src"><?php echo esc_html( $source ? $source : 'Google' ); ?></span></span>
							<?php echo ap_icon( 'google', 'review__g' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</header>
						<?php /* translators: %d: number of stars */ ?>
						<p class="stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'advanced-plumbing' ), $rating ) ); ?>"><?php echo str_repeat( ap_icon( 'star' ), $rating ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<div class="review__text js-clamp"><?php echo wp_kses_post( wpautop( $r->post_content ) ); ?></div>
					</article>
				<?php endforeach; ?>
			</div>
			<div class="slider__nav slider__nav--below">
				<button type="button" class="slider__btn js-slider-prev" aria-label="<?php esc_attr_e( 'Previous reviews', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<button type="button" class="slider__btn js-slider-next" aria-label="<?php esc_attr_e( 'Next reviews', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
		</div>
	</div>
</section>
