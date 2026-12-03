<?php
/**
 * Hero slider. The first photo loads at high priority; the rest load lazily.
 *
 * @var array $instance
 */
defined( 'ABSPATH' ) || exit;
$slides = array_values( array_filter( (array) ( $instance['slides'] ?? array() ), fn( $s ) => ! empty( $s['image'] ) ) );
$url    = ! empty( $instance['button_url'] ) ? sow_esc_url( $instance['button_url'] ) : '';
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
	</div>
	<div class="hero__caption">
		<div class="container">
			<?php if ( ! empty( $instance['title'] ) ) : ?>
				<h1 class="hero__title"><?php echo esc_html( $instance['title'] ); ?></h1>
			<?php endif; ?>
			<?php if ( ! empty( $instance['button_text'] ) && $url ) : ?>
				<a class="btn btn--hero" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $instance['button_text'] ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( count( $slides ) > 1 ) : ?>
		<button type="button" class="hero__ctrl hero__ctrl--prev js-hero-prev" aria-label="<?php esc_attr_e( 'Previous photo', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'left' ); // phpcs:ignore ?></button>
		<button type="button" class="hero__ctrl hero__ctrl--next js-hero-next" aria-label="<?php esc_attr_e( 'Next photo', 'advanced-plumbing' ); ?>"><?php echo ap_icon( 'right' ); // phpcs:ignore ?></button>
	<?php endif; ?>
</section>
