<?php
/**
 * Post tiles grid.
 *
 * @var array    $instance
 * @var WP_Query $posts_query
 * @var int      $paged
 */

defined( 'ABSPATH' ) || exit;

if ( ! $posts_query->have_posts() ) {
	return;
}
if ( ! empty( $instance['title'] ) ) {
	echo '<h3 class="widget-title">' . esc_html( $instance['title'] ) . '</h3>';
}
echo '<div class="cards cards--3">';
while ( $posts_query->have_posts() ) {
	$posts_query->the_post();
	get_template_part(
		'template-parts/card',
		null,
		array(
			'heading' => 'h2',
			'excerpt' => true,
		)
	);
}
echo '</div>';
if ( ! empty( $instance['pagination'] ) && $posts_query->max_num_pages > 1 ) {
	echo '<nav class="pagination" aria-label="' . esc_attr__( 'Blog pages', 'advanced-plumbing' ) . '">';
	echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput
		array(
			'base'      => trailingslashit( get_permalink() ) . '%_%',
			'format'    => 'page/%#%/',
			'current'   => $paged,
			'total'     => $posts_query->max_num_pages,
			'prev_text' => __( 'Previous', 'advanced-plumbing' ),
			'next_text' => __( 'Next', 'advanced-plumbing' ),
		)
	);
	echo '</nav>';
}
wp_reset_postdata();
