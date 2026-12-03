<?php
/**
 * Site footer.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="site-footer">
	<div class="footer__top">
		<div class="container footer__grid">
			<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
				<div class="footer__col footer__col--<?php echo (int) $i; ?>"><?php dynamic_sidebar( 'footer-' . $i ); ?></div>
			<?php endfor; ?>
		</div>
	</div>
	<div class="footer__bottom">
		<div class="container"><?php echo wp_kses_post( ap_opt( 'ap_footer_text' ) ); ?></div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
