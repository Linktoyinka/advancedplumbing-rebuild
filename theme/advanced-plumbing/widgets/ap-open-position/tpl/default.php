<?php
/**
 * Open position.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="position">
	<div class="position__details">
		<h4 class="position__title"><?php echo esc_html( $instance['title'] ?? '' ); ?></h4>
		<?php if ( ! empty( $instance['location'] ) ) : ?>
			<p class="position__location"><?php echo ap_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $instance['location'] ); ?></p>
		<?php endif; ?>
	</div>
	<div class="position__text"><?php echo wp_kses_post( wpautop( $instance['text'] ?? '' ) ); ?></div>
</div>
