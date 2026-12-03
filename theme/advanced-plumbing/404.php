<?php
/**
 * Page not found.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

get_header();
ap_page_header( __( 'Page not found', 'advanced-plumbing' ) );
?>
<div class="container page-content entry-content not-found">
	<p><?php esc_html_e( 'That page has moved or no longer exists. Search the site, see our plumbing services, or call us any time, day or night.', 'advanced-plumbing' ); ?></p>
	<?php get_search_form(); ?>
	<p class="not-found__actions">
		<a class="btn" href="<?php echo esc_url( home_url( '/plumbing-services-sf/' ) ); ?>"><?php esc_html_e( 'Plumbing services', 'advanced-plumbing' ); ?></a>
		<a class="btn btn--outline" href="tel:<?php echo esc_attr( ap_opt( 'ap_phone' ) ); ?>"><?php echo esc_html( ap_opt( 'ap_phone_display' ) ); ?></a>
	</p>
</div>
<?php
get_footer();
