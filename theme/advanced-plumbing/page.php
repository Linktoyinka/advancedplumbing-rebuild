<?php
/**
 * Pages. Page Builder layouts render through the_content(); the home page has no title band
 * because its first row is the hero slider.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$builder = function_exists( 'siteorigin_panels_is_panel' ) && siteorigin_panels_is_panel();
	if ( ! is_front_page() ) {
		ap_page_header( get_the_title() );
	}
	?>
	<div class="container page-content<?php echo $builder ? ' page-content--builder' : ''; ?>">
		<article id="post-<?php the_ID(); ?>" <?php post_class( $builder ? '' : 'entry-content' ); ?>>
			<?php the_content(); ?>
		</article>
	</div>
	<?php
endwhile;
get_footer();
