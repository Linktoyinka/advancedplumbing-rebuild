<?php
/**
 * Theme supports, menus and widget areas.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'advanced-plumbing', AP_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		// Classic Widgets screen: SiteOrigin widget forms (AP Visit, footer, header) edit best there.
		remove_theme_support( 'widgets-block-editor' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 82,
				'width'       => 225,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		// Page Builder: rows can stretch to the full browser width; the theme handles it in CSS (no JS).
		add_theme_support( 'siteorigin-panels', array( 'home-page' => false ) );

		register_nav_menus(
			array(
				'main'   => __( 'Main menu', 'advanced-plumbing' ),
				'footer' => __( 'Footer: services', 'advanced-plumbing' ),
				'company' => __( 'Footer: company', 'advanced-plumbing' ),
			)
		);

		add_image_size( 'ap-card', 540, 360, true );
		add_image_size( 'ap-hero', 1920, 660, true );

		$GLOBALS['content_width'] = 1140;
	}
);

add_action(
	'widgets_init',
	function () {
		$common = array(
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		);
		register_sidebar(
			array_merge(
				$common,
				array(
					'id'          => 'header',
					'name'        => __( 'Header', 'advanced-plumbing' ),
					'description' => __( 'Right side of the header: service area, phone, booking button and social icons.', 'advanced-plumbing' ),
				)
			)
		);
		for ( $i = 1; $i <= 4; $i++ ) {
			register_sidebar(
				array_merge(
					$common,
					array(
						'id'           => 'footer-' . $i,
						/* translators: %d: footer column number */
						'name'         => sprintf( __( 'Footer column %d', 'advanced-plumbing' ), $i ),
						'before_title' => '<h6 class="footer__heading">',
						'after_title'  => '</h6>',
					)
				)
			);
		}
		register_sidebar(
			array_merge(
				$common,
				array(
					'id'          => 'before-footer',
					'name'        => __( 'Before footer (every page)', 'advanced-plumbing' ),
					'description' => __( 'Shown above the footer on every page. Holds the AP Visit block: map, company summary and contact details.', 'advanced-plumbing' ),
				)
			)
		);
		register_sidebar(
			array_merge(
				$common,
				array(
					'id'   => 'blog',
					'name' => __( 'Blog sidebar', 'advanced-plumbing' ),
				)
			)
		);
	}
);

// Imported posts keep their original byline ("Nick B.") without needing a user account for it.
add_filter(
	'the_author',
	function ( $name ) {
		$post = get_post();
		if ( $post && 'post' === $post->post_type ) {
			$byline = get_post_meta( $post->ID, '_ap_author_name', true );
			if ( $byline ) {
				return $byline;
			}
		}
		return $name;
	}
);

// Excerpts for archives.
add_filter( 'excerpt_length', fn() => 32 );
add_filter( 'excerpt_more', fn() => '&hellip;' );

// Search engines: this is a concept copy, keep it out of search results.
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( get_theme_mod( 'ap_noindex', true ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);
add_action(
	'send_headers',
	function () {
		if ( get_theme_mod( 'ap_noindex', true ) ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}
);
