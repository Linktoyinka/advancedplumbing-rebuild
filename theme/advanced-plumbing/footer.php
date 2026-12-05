<?php
/**
 * Site footer: call-to-action band (Customizer), four widget columns, bottom line,
 * and the call and booking bar on phones.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
$ap_tel   = 'tel:' . preg_replace( '/[^0-9+]/', '', ap_opt( 'ap_phone' ) );
$ap_phone = ap_opt( 'ap_phone_display' );
?>
</main>
<?php if ( is_active_sidebar( 'before-footer' ) ) : ?>
	<section class="visit-band" aria-label="<?php esc_attr_e( 'Location and contact details', 'advanced-plumbing' ); ?>">
		<div class="container"><?php dynamic_sidebar( 'before-footer' ); ?></div>
	</section>
<?php endif; ?>
<?php if ( ap_opt( 'ap_cta_title' ) && ! is_page( 'contact-us' ) ) : ?>
	<section class="cta-band" aria-labelledby="cta-band-title">
		<div class="container cta-band__inner">
			<div class="cta-band__text">
				<h2 class="cta-band__title" id="cta-band-title"><?php echo esc_html( ap_opt( 'ap_cta_title' ) ); ?></h2>
				<?php if ( ap_opt( 'ap_cta_text' ) ) : ?>
					<p><?php echo esc_html( ap_opt( 'ap_cta_text' ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="cta-band__actions">
				<a class="btn btn--light" href="<?php echo esc_url( $ap_tel, array( 'tel' ) ); ?>"><?php echo ap_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $ap_phone ); ?></a>
				<?php echo ap_booking_button( '', 'btn--ghost' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	</section>
<?php endif; ?>
<footer class="site-footer">
	<div class="footer__top">
		<div class="container footer__grid">
			<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
				<div class="footer__col footer__col--<?php echo (int) $i; ?>"><?php dynamic_sidebar( 'footer-' . $i ); ?></div>
			<?php endfor; ?>
		</div>
	</div>
	<div class="footer__bottom">
		<div class="container footer__bottom-inner">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo wp_kses_post( ap_opt( 'ap_footer_text' ) ); ?></p>
			<?php if ( ap_opt( 'ap_license' ) ) : ?>
				<p><?php /* translators: %s: license number */ echo esc_html( sprintf( __( 'CA License #%s', 'advanced-plumbing' ), ap_opt( 'ap_license' ) ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</footer>
<div class="action-bar">
	<a class="action-bar__call" href="<?php echo esc_url( $ap_tel, array( 'tel' ) ); ?>"><?php echo ap_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Call now', 'advanced-plumbing' ); ?></a>
	<?php echo ap_booking_button( '', 'action-bar__book' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
