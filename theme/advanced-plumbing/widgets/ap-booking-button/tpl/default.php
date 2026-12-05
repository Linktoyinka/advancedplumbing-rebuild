<?php
/**
 * Booking button.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$align = in_array( $instance['align'] ?? 'left', array( 'left', 'center', 'right', 'full' ), true ) ? $instance['align'] : 'left';
echo '<div class="book-wrap book-wrap--' . esc_attr( $align ) . '">' . ap_booking_button( $instance['text'] ?? '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
