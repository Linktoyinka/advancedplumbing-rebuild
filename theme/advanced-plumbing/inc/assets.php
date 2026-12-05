<?php
/**
 * Front-end assets and speed work: inline CSS, preloaded fonts, fewer requests.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minified main stylesheet, cached until the file changes.
 */
function ap_inline_css() {
	$file = AP_DIR . '/assets/css/main.css';
	$key  = 'ap_css_' . AP_VERSION . '_' . filemtime( $file );
	$css  = get_transient( $key );
	if ( false === $css ) {
		$css = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$css = str_replace( '{{fonts}}', esc_url( AP_URI . '/assets/fonts/' ), $css );
		$css = preg_replace( '!/\*.*?\*/!s', '', $css );
		$css = preg_replace( '/\s+/', ' ', $css );
		$css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
		// After a colon only: a space before one is a descendant selector (".row :is(...)").
		$css = preg_replace( '/:\s+/', ':', $css );
		$css = str_replace( ';}', '}', $css );
		set_transient( $key, $css, MONTH_IN_SECONDS );
	}
	return $css;
}

add_action(
	'wp_head',
	function () {
		foreach ( array( 'roboto-var', 'montserrat-700' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( AP_URI . '/assets/fonts/' . $font . '.woff2' ) );
		}
		echo '<style id="ap-css">' . ap_inline_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script( 'ap-site', AP_URI . '/assets/js/site.js', array(), AP_VERSION . '.' . filemtime( AP_DIR . '/assets/js/site.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );

		// Classic pages: the block library CSS is not used.
		if ( ! is_singular( 'post' ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
		}
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	},
	20
);

// Emoji script and styles are not needed.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Small SiteOrigin stylesheets (layout CSS and the per-widget CSS files the Widgets Bundle generates)
 * are printed inline instead of as separate requests.
 */
add_filter(
	'style_loader_tag',
	function ( $tag, $handle, $href ) {
		$inline = false;
		$path   = '';
		$up     = wp_get_upload_dir();
		$href   = strtok( $href, '?' );
		if ( str_starts_with( $href, $up['baseurl'] . '/siteorigin-widgets/' ) ) {
			$path   = $up['basedir'] . substr( $href, strlen( $up['baseurl'] ) );
			$inline = true;
		} elseif ( str_contains( $href, '/plugins/siteorigin-panels/css/front-flex' ) || preg_match( '#/plugins/so-widgets-bundle/widgets/[a-z-]+/css/[a-z-]+\.css$#', $href ) ) {
			$path   = WP_PLUGIN_DIR . substr( $href, strpos( $href, '/plugins/' ) + 8 );
			$inline = true;
		}
		if ( $inline && $path && is_readable( $path ) && filesize( $path ) < 20000 ) {
			$css = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$css = preg_replace( '/\s+/', ' ', $css );
			// Relative url() paths in plugin CSS must stay valid once inlined.
			$base = trailingslashit( dirname( $href ) );
			$css  = preg_replace( '#url\(\s*([\'"]?)(?!data:|https?:|/)([^\'")]+)\1\s*\)#', 'url($1' . $base . '$2$1)', $css );
			return '<style id="' . esc_attr( $handle ) . '-inline">' . $css . '</style>' . "\n";
		}
		return $tag;
	},
	10,
	3
);

/**
 * Page Builder: stretched rows are handled in CSS, so its row-stretch script (and jQuery for it) is not needed.
 */
add_action(
	'wp_footer',
	function () {
		wp_dequeue_script( 'siteorigin-panels-front-styles' );
	},
	1
);
add_filter( 'siteorigin_panels_settings_defaults', function ( $d ) {
	$d['full-width-container'] = 'body';
	return $d;
} );

/**
 * Brand video dialog. The video file loads only after the visitor asks for it.
 */
add_action(
	'wp_footer',
	function () {
		$video = absint( ap_opt( 'ap_video' ) );
		if ( ! $video ) {
			return;
		}
		$src    = wp_get_attachment_url( $video );
		$poster = absint( ap_opt( 'ap_video_poster' ) );
		printf(
			'<dialog class="video-dialog js-video-dialog" aria-label="%1$s"><button type="button" class="video-dialog__close js-video-close" aria-label="%2$s">%3$s</button><video controls preload="none" playsinline data-src="%4$s"%5$s></video></dialog>',
			esc_attr__( 'Advanced Plumbing & Drain video', 'advanced-plumbing' ),
			esc_attr__( 'Close video', 'advanced-plumbing' ),
			ap_icon( 'close' ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_url( $src ),
			$poster ? ' poster="' . esc_url( wp_get_attachment_image_url( $poster, 'large' ) ) . '"' : ''
		);
	}
);
