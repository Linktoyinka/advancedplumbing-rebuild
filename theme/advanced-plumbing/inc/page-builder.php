<?php
/**
 * SiteOrigin Page Builder integration: theme widgets, widget group, prebuilt layouts.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme widget ids (folders in /widgets).
 */
function ap_widget_ids() {
	return array( 'ap-hero-slider', 'ap-testimonials', 'ap-google-reviews', 'ap-icon-box', 'ap-social-icons', 'ap-booking-button', 'ap-contact-form', 'ap-person-profile', 'ap-open-position', 'ap-post-tiles', 'ap-service-cards', 'ap-call-card', 'ap-visit' );
}

/**
 * Load the theme's SiteOrigin widgets once the Widgets Bundle is available.
 * The bundle loads its own widgets on plugins_loaded, before the theme, so the theme registers its widgets itself.
 */
add_action(
	'after_setup_theme',
	function () {
		if ( ! class_exists( 'SiteOrigin_Widget' ) ) {
			return;
		}
		foreach ( ap_widget_ids() as $id ) {
			$file = AP_DIR . '/widgets/' . $id . '/' . $id . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	},
	20
);

// A notice in wp-admin if the two plugins the theme is built for are missing.
add_action(
	'admin_notices',
	function () {
		if ( class_exists( 'SiteOrigin_Panels' ) && class_exists( 'SiteOrigin_Widget' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'The Advanced Plumbing theme is built for SiteOrigin Page Builder and the SiteOrigin Widgets Bundle. Please install and activate both plugins.', 'advanced-plumbing' ) . '</p></div>';
	}
);

// Page Builder widget dialog: an "Advanced Plumbing" tab listing the theme widgets.
add_filter(
	'siteorigin_panels_widget_dialog_tabs',
	function ( $tabs ) {
		$tabs['advanced_plumbing'] = array(
			'title'  => __( 'Advanced Plumbing', 'advanced-plumbing' ),
			'filter' => array( 'groups' => array( 'advanced_plumbing' ) ),
		);
		return $tabs;
	},
	20
);
add_filter(
	'siteorigin_panels_widgets',
	function ( $widgets ) {
		foreach ( $widgets as $class => $w ) {
			if ( str_starts_with( $class, 'AP_' ) ) {
				$widgets[ $class ]['groups'] = array( 'advanced_plumbing' );
				$widgets[ $class ]['icon']   = 'dashicons dashicons-hammer';
			}
		}
		return $widgets;
	},
	20
);

// Prebuilt layouts in Page Builder's "Layouts" dialog, saved from the real pages.
add_filter(
	'siteorigin_panels_prebuilt_layouts',
	function ( $layouts ) {
		foreach ( glob( AP_DIR . '/layouts/*.json' ) as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_array( $data ) && ! empty( $data['widgets'] ) ) {
				$layouts[ 'ap-' . basename( $file, '.json' ) ] = $data;
			}
		}
		return $layouts;
	}
);
