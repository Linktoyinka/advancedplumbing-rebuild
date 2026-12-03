<?php
/**
 * Small template helpers: icons, breadcrumbs, page title band, social links, booking button.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icon (no icon font).
 *
 * @param string $name  Icon name.
 * @param string $class Extra class.
 * @return string
 */
function ap_icon( $name, $class = '' ) {
	$paths = array(
		'building' => '<path d="M4 2h11v20H4zM15 8h5v14h-5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M7 5h2v2H7zm3 0h2v2h-2zM7 9h2v2H7zm3 0h2v2h-2zm-3 4h2v2H7zm3 0h2v2h-2zm-2 4h3v5H8zm9-6h1.5v2H17zm0 4h1.5v2H17z" fill="currentColor"/>',
		'phone'    => '<path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/>',
		'yelp'     => '<path fill="currentColor" d="M12.3 1.6c-.4-.6-1.5-.6-3.2-.1C7.4 2 6 2.8 5.7 3.4c-.2.4 0 .9.2 1.3l4.6 7.9c.6 1.1 1.4 1 2 .7.6-.3.8-.9.7-2.1l-.6-8.7c0-.4-.1-.7-.3-.9zM11 15.6c.4-.4.4-1.1-.1-1.4l-4.3-2.3c-.6-.3-1.3 0-1.4.6-.3 1.6-.2 3.3.3 4.7.2.6.9.9 1.5.6zm2.4 1.3c-.5-.3-1.2 0-1.3.6l-.4 4.8c0 .6.5 1.1 1.1 1 1.5-.3 2.9-1 4-2 .5-.4.5-1.1 0-1.5zm1.2-3.5c-.6.2-.6 1-.2 1.4l3.6 3.1c.5.4 1.2.3 1.5-.3.6-1.4.9-2.9.8-4.4-.1-.6-.7-.9-1.3-.8zm-.2-2.1c.1.6.8 1 1.4.7l4.4-2c.6-.3.7-1 .3-1.5a8.7 8.7 0 0 0-3.4-3c-.6-.3-1.2 0-1.4.6z"/>',
		'facebook' => '<path fill="currentColor" d="M14 8.5V6.4c0-.9.6-1.1 1-1.1h2.6V1.4L14 1.4c-4 0-4.8 3-4.8 4.8v2.3H6.8v4h2.4V22.6H14V12.5h3.2l.4-4z"/>',
		'linkedin' => '<path fill="currentColor" d="M5.3 3.5a2.2 2.2 0 1 1 0 4.4 2.2 2.2 0 0 1 0-4.4zM3.4 9.6h3.8V21H3.4zm6.1 0h3.6v1.6c.5-.9 1.8-1.9 3.6-1.9 3.9 0 4.6 2.5 4.6 5.8V21h-3.8v-5.3c0-1.3 0-2.9-1.8-2.9s-2.1 1.4-2.1 2.8V21H9.5z"/>',
		'play'     => '<path fill="currentColor" d="M12 1.5a10.5 10.5 0 1 0 0 21 10.5 10.5 0 0 0 0-21zm-2.2 6.3 6.2 4.2-6.2 4.2z"/>',
		'menu'     => '<path fill="currentColor" d="M3 5h18v2.4H3zm0 5.8h18v2.4H3zm0 5.8h18V19H3z"/>',
		'close'    => '<path fill="currentColor" d="m6.2 4.5 5.8 5.8 5.8-5.8 1.7 1.7-5.8 5.8 5.8 5.8-1.7 1.7-5.8-5.8-5.8 5.8-1.7-1.7 5.8-5.8-5.8-5.8z"/>',
		'left'     => '<path fill="currentColor" d="M15.4 4 7.4 12l8 8 1.7-1.7L10.8 12l6.3-6.3z"/>',
		'right'    => '<path fill="currentColor" d="M8.6 4 6.9 5.7l6.3 6.3-6.3 6.3L8.6 20l8-8z"/>',
		'calendar' => '<path fill="currentColor" d="M7 2h2v2h6V2h2v2h3v18H4V4h3zm11 7H6v11h12z"/>',
		'user'     => '<path fill="currentColor" d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v3h16v-3c0-2.8-3.6-5-8-5z"/>',
		'folder'   => '<path fill="currentColor" d="M2 5h7l2 2h11v13H2z"/>',
		'star'     => '<path fill="currentColor" d="m12 2.5 2.9 6.2 6.7.7-5 4.6 1.4 6.6L12 17.2l-5.9 3.4 1.4-6.6-5-4.6 6.7-.7z"/>',
		'pin'      => '<path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
		'clock'    => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>',
		'arrow'    => '<path d="M5 12h13m-5-5 5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'shield'   => '<path d="M12 2.5 4.5 5.5v6c0 4.7 3.2 8.6 7.5 10 4.3-1.4 7.5-5.3 7.5-10v-6z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="m8.5 12 2.5 2.5 4.5-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
		'quote'    => '<path fill="currentColor" d="M4 18.5V13c0-4 2.2-6.8 6-7.8l.8 1.7c-2.2.8-3.4 2.3-3.6 4.4H10v7.2zm9.5 0V13c0-4 2.2-6.8 6-7.8l.8 1.7c-2.2.8-3.4 2.3-3.6 4.4h2.8v7.2z"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.9"/>',
		'google'   => '<path fill="#4285F4" d="M22.5 12.3c0-.8-.1-1.5-.2-2.2H12v4.2h5.9a5 5 0 0 1-2.2 3.3v2.7h3.5c2.1-1.9 3.3-4.7 3.3-8z"/><path fill="#34A853" d="M12 23c3 0 5.5-1 7.3-2.7l-3.5-2.7c-1 .7-2.3 1-3.8 1-2.9 0-5.4-2-6.3-4.6H2.1v2.8A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.7 14a6.6 6.6 0 0 1 0-4.1V7.1H2.1a11 11 0 0 0 0 9.8z"/><path fill="#EA4335" d="M12 5.4c1.6 0 3.1.6 4.2 1.7l3.2-3.2A11 11 0 0 0 2.1 7.1l3.6 2.8C6.6 7.3 9.1 5.4 12 5.4z"/>',
	);
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon-' . esc_attr( $name . ( $class ? ' ' . $class : '' ) ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Social links from the Customizer.
 */
function ap_social_links() {
	$out = '<div class="social-icons">';
	foreach ( array(
		'yelp'     => 'Yelp',
		'facebook' => 'Facebook',
		'linkedin' => 'LinkedIn',
	) as $key => $label ) {
		$url = ap_opt( 'ap_' . $key );
		if ( $url ) {
			/* translators: %s: social network */
			$out .= '<a class="social-icons__link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( sprintf( __( 'Advanced Plumbing on %s', 'advanced-plumbing' ), $label ) ) . '">' . ap_icon( $key ) . '</a>';
		}
	}
	return $out . '</div>';
}

/**
 * Housecall Pro booking button. Their script loads only when the button is clicked.
 *
 * @param string $text  Button text.
 * @param string $class Extra classes.
 */
function ap_booking_button( $text = '', $class = '' ) {
	$text = $text ? $text : __( 'Book online', 'advanced-plumbing' );
	return '<button type="button" class="btn btn--book js-book ' . esc_attr( $class ) . '" data-token="' . esc_attr( ap_opt( 'ap_booking_token' ) ) . '" data-org="' . esc_attr( ap_opt( 'ap_booking_org' ) ) . '">' . esc_html( $text ) . '</button>';
}

/**
 * Breadcrumb trail for pages, posts and archives.
 */
function ap_breadcrumbs() {
	$home  = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
	$items = array( $home );
	if ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $anc ) {
			$items[] = '<a href="' . esc_url( get_permalink( $anc ) ) . '">' . esc_html( get_the_title( $anc ) ) . '</a>';
		}
		$items[] = '<span aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_singular( 'post' ) ) {
		$blog = get_page_by_path( 'blog' );
		if ( $blog ) {
			$items[] = '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( get_the_title( $blog ) ) . '</a>';
		}
		$items[] = '<span aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_category() || is_tag() ) {
		$items[] = '<span aria-current="page">' . esc_html( single_term_title( '', false ) ) . '</span>';
	} elseif ( is_search() ) {
		$items[] = '<span aria-current="page">' . esc_html__( 'Search', 'advanced-plumbing' ) . '</span>';
	} elseif ( is_404() ) {
		$items[] = '<span aria-current="page">' . esc_html__( 'Page not found', 'advanced-plumbing' ) . '</span>';
	}
	return '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'advanced-plumbing' ) . '">' . implode( '<span class="breadcrumbs__sep" aria-hidden="true">/</span>', $items ) . '</nav>';
}

/**
 * Grey page title band with breadcrumbs (every page except the home page).
 *
 * @param string $title Title to show.
 */
function ap_page_header( $title ) {
	$bg    = absint( ap_opt( 'ap_header_bg' ) );
	$style = '';
	if ( $bg ) {
		$src = wp_get_attachment_image_url( $bg, 'ap-hero' );
		if ( $src ) {
			$style = ' style="background-image:url(' . esc_url( $src ) . ')"';
		}
	}
	// Pages get a short line (the page's SEO description) and the call and booking buttons.
	$extra = '';
	if ( is_page() ) {
		$lead = get_post_meta( get_the_ID(), '_ap_seo_description', true );
		if ( $lead ) {
			$extra .= '<p class="page-header__lead">' . esc_html( $lead ) . '</p>';
		}
		$tel    = 'tel:' . preg_replace( '/[^0-9+]/', '', ap_opt( 'ap_phone' ) );
		$extra .= '<div class="page-header__actions"><a class="btn" href="' . esc_url( $tel, array( 'tel' ) ) . '">' . ap_icon( 'phone' ) . esc_html( sprintf( /* translators: %s: phone number */ __( 'Call %s', 'advanced-plumbing' ), ap_opt( 'ap_phone_display' ) ) ) . '</a>'
			. ap_booking_button( '', 'btn--ghost' ) . '</div>';
		$extra .= '<ul class="page-header__points"><li><span class="stars" aria-hidden="true">' . str_repeat( ap_icon( 'star' ), 5 ) . '</span>' . esc_html__( '5.0 on Google, 480 reviews', 'advanced-plumbing' ) . '</li><li>' . ap_icon( 'check' ) . esc_html__( 'Free estimates', 'advanced-plumbing' ) . '</li><li>' . ap_icon( 'check' ) . esc_html__( 'Open 24/7', 'advanced-plumbing' ) . '</li></ul>';
	}
	echo '<div class="page-header' . ( $style ? ' page-header--photo' : '' ) . ( $extra ? ' page-header--lg' : '' ) . '"' . $style . '><div class="container page-header__inner">' . ap_breadcrumbs() . '<h1 class="page-header__title">' . esc_html( $title ) . '</h1>' . $extra . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Brand video dialog trigger.
 */
function ap_video_link() {
	$video = absint( ap_opt( 'ap_video' ) );
	if ( ! $video ) {
		return '';
	}
	return '<button type="button" class="video-link js-video-open">' . esc_html__( 'Watch the video', 'advanced-plumbing' ) . ' ' . ap_icon( 'play' ) . '</button>';
}
