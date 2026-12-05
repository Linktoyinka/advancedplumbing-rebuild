<?php
/**
 * Archives, categories, tags, search results and the fallback template.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_search() ) {
	/* translators: %s: search terms */
	$ap_title = sprintf( __( 'Search results for "%s"', 'advanced-plumbing' ), get_search_query() );
} elseif ( is_archive() ) {
	$ap_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$ap_title = __( 'Blog', 'advanced-plumbing' );
}
ap_page_header( $ap_title );
?>
<div class="container page-content layout-sidebar">
	<div class="archive">
		<?php if ( is_search() ) : ?>
			<?php get_search_form(); ?>
		<?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="cards cards--2">
				<?php
				while ( have_posts() ) {
					the_post();
					get_template_part( 'template-parts/card', null, array( 'excerpt' => true ) );
				}
				?>
			</div>
			<?php
			the_posts_pagination(
				array(
					'prev_text' => __( 'Previous', 'advanced-plumbing' ),
					'next_text' => __( 'Next', 'advanced-plumbing' ),
				)
			);
			?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found. Try a different search, or call us.', 'advanced-plumbing' ); ?></p>
		<?php endif; ?>
	</div>
	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
