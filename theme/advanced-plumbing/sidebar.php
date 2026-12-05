<?php
/**
 * Blog sidebar. Falls back to recent posts and categories when the Blog sidebar has no widgets.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="sidebar" aria-label="<?php esc_attr_e( 'Blog sidebar', 'advanced-plumbing' ); ?>">
	<?php
	if ( is_active_sidebar( 'blog' ) ) {
		dynamic_sidebar( 'blog' );
	} else {
		the_widget(
			'WP_Widget_Recent_Posts',
			array(
				'title'  => __( 'Recent posts', 'advanced-plumbing' ),
				'number' => 6,
			),
			array(
				'before_title' => '<h3 class="widget-title">',
				'after_title'  => '</h3>',
			)
		);
		the_widget(
			'WP_Widget_Categories',
			array( 'title' => __( 'Categories', 'advanced-plumbing' ) ),
			array(
				'before_title' => '<h3 class="widget-title">',
				'after_title'  => '</h3>',
			)
		);
	}
	?>
</aside>
