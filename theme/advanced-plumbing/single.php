<?php
/**
 * Blog post.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$blog = get_page_by_path( 'blog' );
	ap_page_header( $blog ? get_the_title( $blog ) : __( 'Blog', 'advanced-plumbing' ) );
	?>
	<div class="container page-content layout-sidebar">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-single' ); ?>>
			<header class="post-single__header">
				<h1 class="post-single__title"><?php the_title(); ?></h1>
				<?php get_template_part( 'template-parts/post-meta' ); ?>
			</header>
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail(
					'large',
					array(
						'class'         => 'post-single__image',
						'fetchpriority' => 'high',
						'loading'       => 'eager',
						'sizes'         => '(min-width: 1200px) 780px, 100vw',
					)
				);
			}
			?>
			<div class="entry-content"><?php the_content(); ?></div>
			<?php get_template_part( 'template-parts/related' ); ?>
		</article>
		<?php get_sidebar(); ?>
	</div>
	<?php
endwhile;
get_footer();
