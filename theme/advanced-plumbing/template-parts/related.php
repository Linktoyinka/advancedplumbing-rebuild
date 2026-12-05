<?php
/**
 * Related posts: same category first, newest first.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

$ap_cats = wp_get_post_categories( get_the_ID() );
$ap_rel  = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'post__not_in'        => array( get_the_ID() ),
		'category__in'        => $ap_cats,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( $ap_rel->have_posts() ) :
	?>
	<section class="related" aria-labelledby="related-title">
		<h2 class="related__title" id="related-title"><?php esc_html_e( 'Related posts', 'advanced-plumbing' ); ?></h2>
		<div class="cards cards--3">
			<?php
			while ( $ap_rel->have_posts() ) {
				$ap_rel->the_post();
				get_template_part( 'template-parts/card', null, array( 'heading' => 'h3' ) );
			}
			wp_reset_postdata();
			?>
		</div>
	</section>
	<?php
endif;
