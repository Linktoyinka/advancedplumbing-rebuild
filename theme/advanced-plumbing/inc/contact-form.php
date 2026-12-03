<?php
/**
 * Contact form handler for the "AP Contact Form" widget.
 * Sends each valid message to the site admin email with wp_mail() and stores a copy under Messages.
 * Nonce, honeypot, a minimum fill time and a per-IP rate limit keep spam out.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'ap_message',
			array(
				'labels'          => array(
					'name'          => __( 'Messages', 'advanced-plumbing' ),
					'singular_name' => __( 'Message', 'advanced-plumbing' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 26,
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

/**
 * Form fields: name => label, type, required.
 */
function ap_form_fields() {
	return array(
		'first_name' => array( __( 'First name', 'advanced-plumbing' ), 'text', true, 'given-name' ),
		'last_name'  => array( __( 'Last name', 'advanced-plumbing' ), 'text', true, 'family-name' ),
		'email'      => array( __( 'Email', 'advanced-plumbing' ), 'email', true, 'email' ),
		'phone'      => array( __( 'Telephone', 'advanced-plumbing' ), 'tel', false, 'tel' ),
		'source'     => array( __( 'How did you hear about us?', 'advanced-plumbing' ), 'text', false, 'off' ),
		'message'    => array( __( 'Message', 'advanced-plumbing' ), 'textarea', false, 'off' ),
	);
}

add_action( 'admin_post_nopriv_ap_contact', 'ap_handle_contact' );
add_action( 'admin_post_ap_contact', 'ap_handle_contact' );

/**
 * Validate and send a contact message, then return to the page.
 */
function ap_handle_contact() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( array( 'ap_sent', 'ap_error' ), $back );
	$fail = function ( $code ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'ap_error', $code, $back ) . '#ap-contact' );
		exit;
	};

	if ( ! isset( $_POST['ap_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ap_nonce'] ), 'ap_contact' ) ) {
		$fail( 'expired' );
	}
	// Honeypot and minimum time on page: bots fill everything instantly.
	$started = (int) ( $_POST['ap_t'] ?? 0 );
	if ( ! empty( $_POST['ap_website'] ) || ( $started && time() - $started < 3 ) ) {
		wp_safe_redirect( add_query_arg( 'ap_sent', 1, $back ) . '#ap-contact' );
		exit;
	}
	$ip  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key = 'ap_rate_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		$fail( 'busy' );
	}

	$data = array();
	foreach ( ap_form_fields() as $name => $f ) {
		$raw = wp_unslash( $_POST[ 'ap_' . $name ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$val = 'textarea' === $f[1] ? sanitize_textarea_field( $raw ) : ( 'email' === $f[1] ? sanitize_email( $raw ) : sanitize_text_field( $raw ) );
		if ( $f[2] && '' === $val ) {
			$fail( 'missing' );
		}
		$data[ $name ] = $val;
	}
	if ( ! is_email( $data['email'] ) ) {
		$fail( 'email' );
	}
	if ( empty( $_POST['ap_consent'] ) ) {
		$fail( 'consent' );
	}

	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$lines = array();
	foreach ( ap_form_fields() as $name => $f ) {
		$lines[] = $f[0] . ': ' . $data[ $name ];
	}
	$lines[] = __( 'Opt-in notice: accepted', 'advanced-plumbing' );
	$lines[] = __( 'Page:', 'advanced-plumbing' ) . ' ' . $back;
	$body    = implode( "\n", $lines );
	$name    = trim( $data['first_name'] . ' ' . $data['last_name'] );

	wp_insert_post(
		array(
			'post_type'    => 'ap_message',
			'post_status'  => 'private',
			'post_title'   => $name . ' (' . $data['email'] . ')',
			'post_content' => $body,
		)
	);
	wp_mail(
		get_option( 'admin_email' ),
		/* translators: %s: sender name */
		sprintf( __( 'New website message from %s', 'advanced-plumbing' ), $name ),
		$body,
		array( 'Reply-To: ' . $name . ' <' . $data['email'] . '>' )
	);

	wp_safe_redirect( add_query_arg( 'ap_sent', 1, $back ) . '#ap-contact' );
	exit;
}
