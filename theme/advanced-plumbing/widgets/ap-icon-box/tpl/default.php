<?php
/**
 * Icon box.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$url = ! empty( $instance['url'] ) ? sow_esc_url( $instance['url'] ) : '';
$tag = $url ? 'a' : 'div';
?>
<<?php echo esc_html( $tag ); ?> class="icon-box"<?php echo $url ? ' href="' . esc_url( $url, array( 'http', 'https', 'tel', 'mailto' ) ) . '"' : ''; ?>>
	<?php echo ap_icon( $instance['icon'] ?? 'building', 'icon-box__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<span class="icon-box__text">
		<?php if ( ! empty( $instance['title'] ) ) : ?>
			<span class="icon-box__title"><?php echo esc_html( $instance['title'] ); ?></span>
		<?php endif; ?>
		<span class="icon-box__subtitle"><?php echo esc_html( $instance['subtitle'] ?? '' ); ?></span>
	</span>
</<?php echo esc_html( $tag ); ?>>
