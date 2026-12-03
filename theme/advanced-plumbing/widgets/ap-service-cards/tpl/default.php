<?php
/**
 * Service cards. The whole card is clickable through the title link.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$cards = array_filter( (array) ( $instance['cards'] ?? array() ), fn( $c ) => ! empty( $c['title'] ) || ! empty( $c['image'] ) );
if ( ! $cards ) {
	return;
}
$cols = in_array( (string) ( $instance['columns'] ?? '3' ), array( '2', '3', '4' ), true ) ? (string) $instance['columns'] : '3';
?>
<div class="services services--<?php echo esc_attr( $cols ); ?>">
	<?php
	foreach ( $cards as $c ) :
		$url = ! empty( $c['url'] ) ? sow_esc_url( $c['url'] ) : '';
		?>
		<article class="service<?php echo $url ? ' service--link' : ''; ?>">
			<?php if ( ! empty( $c['image'] ) ) : ?>
				<div class="service__media">
					<?php echo wp_get_attachment_image( (int) $c['image'], 'ap-card', false, array( 'sizes' => '(min-width: 1200px) 370px, (min-width: 760px) 45vw, 100vw' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="service__body">
				<?php if ( ! empty( $c['title'] ) ) : ?>
					<h3 class="service__title">
						<?php if ( $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $c['title'] ); ?>
						<?php endif; ?>
					</h3>
				<?php endif; ?>
				<?php if ( ! empty( $c['text'] ) ) : ?>
					<p class="service__text"><?php echo esc_html( $c['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( $url && ! empty( $instance['link_text'] ) ) : ?>
					<span class="service__more" aria-hidden="true"><?php echo esc_html( $instance['link_text'] ); ?><?php echo ap_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endif; ?>
			</div>
		</article>
	<?php endforeach; ?>
</div>
