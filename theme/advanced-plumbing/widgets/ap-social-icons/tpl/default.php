<?php
/**
 * Social icons.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

if ( ! empty( $instance['title'] ) ) {
	echo '<h3 class="widget-title">' . esc_html( $instance['title'] ) . '</h3>';
}
echo ap_social_links(); // phpcs:ignore WordPress.Security.EscapeOutput
