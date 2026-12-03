<?php
/**
 * Post card for archives, search, related posts and the Post Tiles widget.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
$ap_heading = $args['heading'] ?? 'h2';
?>
<article <?php post_class( 'card' ); ?>>
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( 'ap-card', array( 'sizes' => '(min-width: 1200px) 360px, (min-width: 700px) 45vw, 100vw' ) );
		}
		?>
	</a>
	<div class="card__body">
		<<?php echo tag_escape( $ap_heading ); ?> class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo tag_escape( $ap_heading ); ?>>
		<p class="card__date"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
		<?php if ( ! empty( $args['excerpt'] ) ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
