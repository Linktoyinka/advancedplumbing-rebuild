<?php
/**
 * Hero: photo slider with heading, text, call and booking buttons, rating and short points.
 * The first photo loads at high priority; the rest load lazily.
 *
 * @var array $instance
 */
defined( 'ABSPATH' ) || exit;
$slides = array_values( array_filter( (array) ( $instance['slides'] ?? array() ), fn( $s ) => ! empty( $s['image'] ) ) );
$url    = ! empty( $instance['button_url'] ) ? sow_esc_url( $instance['button_url'] ) : '';
$points = array_filter( (array) ( $instance['points'] ?? array() ), fn( $p ) => ! empty( $p['text'] ) );
$is_tel = 0 === strpos( $url, 'tel:' );
?>
<section class="hero js-hero" data-interval="<?php echo (int) ( $instance['interval'] ?? 6 ); ?>" aria-roledescription="carousel" aria-label="<?php echo esc_attr( $instance['title'] ?? '' ); ?>">
	<div class="hero__slides">
		<?php foreach ( $slides as $i => $slide ) : ?>
			<div class="hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( '%d / %d', $i + 1, count( $slides ) ) ); ?>"<?php echo 0 === $i ? '' : ' aria-hidden="true"'; ?>>
				<?php
				echo wp_get_attachment_image(
					(int) $slide['image'],
					'full',
					false,
					array(
						'alt'           => $slide['alt'] ?? '',
						'sizes'         => '100vw',
						'loading'       => 0 === $i ? 'eager' : 'lazy',
						'fetchpriority' => 0 === $i ? 'high' : 'low',
						'decoding'      => 0 === $i ? 'sync' : 'async',
						'class'         => 'hero__img',
					)
				);
				?>
			</div>
		<?php endforeach; ?>
		<?php if ( count( $slides ) > 1 ) : ?>
			<div class="hero__ctrls">
				<button type="button" class="hero__ctrl js-hero-prev" aria-label="<?php esc_attr_e( 'Previous photo', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<button type="button" class="hero__ctrl js-hero-next" aria-label="<?php esc_attr_e( 'Next photo', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
		<?php endif; ?>
	</div>
	<div class="hero__caption">
		<div class="container">
			<div class="hero__content">
				<?php if ( ! empty( $instance['eyebrow'] ) ) : ?>
					<p class="hero__eyebrow"><span class="hero__dot" aria-hidden="true"></span><?php echo esc_html( $instance['eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $instance['title'] ) ) : ?>
					<h1 class="hero__title"><?php echo esc_html( $instance['title'] ); ?></h1>
				<?php endif; ?>
				<?php if ( ! empty( $instance['text'] ) ) : ?>
					<p class="hero__text"><?php echo esc_html( $instance['text'] ); ?></p>
				<?php endif; ?>
				<div class="hero__actions">
					<?php if ( ! empty( $instance['button_text'] ) && $url ) : ?>
						<a class="btn btn--lg" href="<?php echo esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ); ?>"><?php echo $is_tel ? ap_icon( 'phone' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $instance['button_text'] ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $instance['booking'] ) ) : ?>
						<?php echo ap_booking_button( '', 'btn--lg btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $instance['rating'] ) || $points ) : ?>
					<ul class="hero__points">
						<?php if ( ! empty( $instance['rating'] ) ) : ?>
							<li class="hero__rating"><span class="stars" aria-hidden="true"><?php echo str_repeat( ap_icon( 'star' ), 5 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $instance['rating'] ); ?></li>
						<?php endif; ?>
						<?php foreach ( $points as $p ) : ?>
							<li><?php echo ap_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $p['text'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
