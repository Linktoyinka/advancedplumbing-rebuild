<?php
/**
 * Site header.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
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
<header class="site-header">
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
		<button type="button" class="nav-toggle js-nav-toggle" aria-expanded="false" aria-controls="main-nav">
			<?php echo ap_icon( 'menu', 'nav-toggle__open' ) . ap_icon( 'close', 'nav-toggle__close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span><?php esc_html_e( 'Menu', 'advanced-plumbing' ); ?></span>
		</button>
		<?php if ( is_active_sidebar( 'header' ) ) : ?>
			<div class="header__widgets"><?php dynamic_sidebar( 'header' ); ?></div>
		<?php endif; ?>
	</div>
	<nav class="main-nav" id="main-nav" aria-label="<?php esc_attr_e( 'Main menu', 'advanced-plumbing' ); ?>">
		<div class="container main-nav__inner">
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
			echo ap_video_link(); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
	</nav>
</header>
<main id="content" class="site-main">
