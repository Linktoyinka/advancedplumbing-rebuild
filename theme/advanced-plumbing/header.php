<?php
/**
 * Site header: info bar, sticky main header with logo, menu, phone and booking.
 * The right side of the main header is the "Header" widget area.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
$ap_tel = 'tel:' . preg_replace( '/[^0-9+]/', '', ap_opt( 'ap_phone' ) );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'advanced-plumbing' ); ?></a>
<div class="topbar">
	<div class="container topbar__inner">
		<ul class="topbar__facts">
			<?php if ( ap_opt( 'ap_service_area' ) ) : ?>
				<li><?php echo ap_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php /* translators: %s: service area */ echo esc_html( sprintf( __( 'Serving the %s', 'advanced-plumbing' ), ap_opt( 'ap_service_area' ) ) ); ?></li>
			<?php endif; ?>
			<li><?php echo ap_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Open 24 hours, 7 days a week', 'advanced-plumbing' ); ?></li>
			<?php if ( ap_opt( 'ap_license' ) ) : ?>
				<li class="topbar__license"><?php echo ap_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php /* translators: %s: license number */ echo esc_html( sprintf( __( 'License #%s', 'advanced-plumbing' ), ap_opt( 'ap_license' ) ) ); ?></li>
			<?php endif; ?>
		</ul>
		<div class="topbar__end">
			<?php echo ap_video_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo ap_social_links(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<a class="topbar__phone" href="<?php echo esc_url( $ap_tel, array( 'tel' ) ); ?>"><?php echo ap_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( ap_opt( 'ap_phone_display' ) ); ?></a>
		</div>
	</div>
</div>
<header class="site-header js-header">
	<div class="container header">
		<div class="header__logo">
			<?php
			if ( has_custom_logo() ) {
				the_custom_logo();
			} else {
				echo '<a href="' . esc_url( home_url( '/' ) ) . '" rel="home" class="header__name">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
			}
			?>
		</div>
		<nav class="main-nav" id="main-nav" aria-label="<?php esc_attr_e( 'Main menu', 'advanced-plumbing' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'main',
					'container'      => false,
					'menu_class'     => 'menu',
					'fallback_cb'    => false,
					'depth'          => 3,
				)
			);
			?>
			<div class="main-nav__extra"><?php echo ap_video_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</nav>
		<?php if ( is_active_sidebar( 'header' ) ) : ?>
			<div class="header__widgets"><?php dynamic_sidebar( 'header' ); ?></div>
		<?php endif; ?>
		<a class="header__call" href="<?php echo esc_url( $ap_tel, array( 'tel' ) ); ?>" aria-label="<?php /* translators: %s: phone number */ echo esc_attr( sprintf( __( 'Call %s', 'advanced-plumbing' ), ap_opt( 'ap_phone_display' ) ) ); ?>"><?php echo ap_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<button type="button" class="nav-toggle js-nav-toggle" aria-expanded="false" aria-controls="main-nav">
			<?php echo ap_icon( 'menu', 'nav-toggle__open' ) . ap_icon( 'close', 'nav-toggle__close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'advanced-plumbing' ); ?></span>
		</button>
	</div>
</header>
<main id="content" class="site-main">
