<?php
/**
 * Call card.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$points = array_filter( (array) ( $instance['points'] ?? array() ), fn( $p ) => ! empty( $p['text'] ) );
$tel    = 'tel:' . preg_replace( '/[^0-9+]/', '', ap_opt( 'ap_phone' ) );
?>
<div class="call-card">
	<?php if ( ! empty( $instance['title'] ) ) : ?>
		<h3 class="call-card__title"><?php echo esc_html( $instance['title'] ); ?></h3>
	<?php endif; ?>
	<?php if ( ! empty( $instance['text'] ) ) : ?>
		<p class="call-card__text"><?php echo esc_html( $instance['text'] ); ?></p>
	<?php endif; ?>
	<?php if ( $points ) : ?>
		<ul class="checklist checklist--light">
			<?php foreach ( $points as $p ) : ?>
				<li><?php echo esc_html( $p['text'] ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( ! empty( $instance['phone'] ) ) : ?>
		<a class="call-card__phone" href="<?php echo esc_url( $tel, array( 'tel' ) ); ?>">
			<span class="call-card__icon"><?php echo ap_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="call-card__num"><small><?php esc_html_e( 'Call us 24/7', 'advanced-plumbing' ); ?></small><?php echo esc_html( ap_opt( 'ap_phone_display' ) ); ?></span>
		</a>
	<?php endif; ?>
	<?php if ( ! empty( $instance['booking'] ) ) : ?>
		<?php echo ap_booking_button( __( 'Book online', 'advanced-plumbing' ), 'btn--block' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endif; ?>
</div>
