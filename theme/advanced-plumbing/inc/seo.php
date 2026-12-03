<?php
/**
 * SEO title and description per page and post (an "SEO" box under the editor),
 * Open Graph tags and Plumber structured data.
 *
 * Skipped automatically when an SEO plugin (Rank Math, Yoast, SEOPress) is active.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

/**
 * True when a dedicated SEO plugin handles titles and meta.
 */
function ap_seo_plugin_active() {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

add_action(
	'add_meta_boxes',
	function () {
		if ( ap_seo_plugin_active() ) {
			return;
		}
		add_meta_box( 'ap-seo', __( 'SEO', 'advanced-plumbing' ), 'ap_seo_box', array( 'page', 'post' ), 'normal', 'low' );
	}
);

/**
 * SEO meta box.
 *
 * @param WP_Post $post Post.
 */
function ap_seo_box( $post ) {
	wp_nonce_field( 'ap_seo', 'ap_seo_nonce' );
	$t = get_post_meta( $post->ID, '_ap_seo_title', true );
	$d = get_post_meta( $post->ID, '_ap_seo_description', true );
	echo '<p><label for="ap_seo_title"><strong>' . esc_html__( 'Title in search results', 'advanced-plumbing' ) . '</strong></label><br><input type="text" class="widefat" id="ap_seo_title" name="ap_seo_title" value="' . esc_attr( $t ) . '"></p>';
	echo '<p><label for="ap_seo_description"><strong>' . esc_html__( 'Description in search results', 'advanced-plumbing' ) . '</strong></label><br><textarea class="widefat" rows="3" id="ap_seo_description" name="ap_seo_description">' . esc_textarea( $d ) . '</textarea></p>';
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['ap_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ap_seo_nonce'] ), 'ap_seo' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_ap_seo_title', sanitize_text_field( wp_unslash( $_POST['ap_seo_title'] ?? '' ) ) );
		update_post_meta( $post_id, '_ap_seo_description', sanitize_textarea_field( wp_unslash( $_POST['ap_seo_description'] ?? '' ) ) );
	}
);

add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( ap_seo_plugin_active() || ! is_singular() ) {
			return $title;
		}
		$t = get_post_meta( get_queried_object_id(), '_ap_seo_title', true );
		return $t ? $t : $title;
	}
);

add_action(
	'wp_head',
	function () {
		if ( ap_seo_plugin_active() ) {
			return;
		}
		$desc  = '';
		$image = '';
		$title = wp_get_document_title();
		if ( is_singular() ) {
			$id    = get_queried_object_id();
			$desc  = get_post_meta( $id, '_ap_seo_description', true );
			$desc  = $desc ? $desc : wp_strip_all_tags( get_the_excerpt( $id ) );
			$image = get_the_post_thumbnail_url( $id, 'large' );
		} elseif ( is_category() || is_tag() ) {
			$desc = wp_strip_all_tags( term_description() );
		}
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		}

		if ( is_front_page() ) {
			$data = array(
				'@context'  => 'https://schema.org',
				'@type'     => 'Plumber',
				'name'      => get_bloginfo( 'name' ),
				'url'       => home_url( '/' ),
				'telephone' => ap_opt( 'ap_phone' ),
				'address'   => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '3450 Sacramento St #204',
					'addressLocality' => 'San Francisco',
					'addressRegion'   => 'CA',
					'postalCode'      => '94118',
					'addressCountry'  => 'US',
				),
				'areaServed' => ap_opt( 'ap_service_area' ),
				'openingHours' => 'Mo-Su 00:00-23:59',
				'sameAs'     => array_values( array_filter( array( ap_opt( 'ap_yelp' ), ap_opt( 'ap_facebook' ), ap_opt( 'ap_linkedin' ) ) ) ),
			);
			$logo = get_theme_mod( 'custom_logo' );
			if ( $logo ) {
				$data['logo'] = wp_get_attachment_image_url( $logo, 'full' );
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	},
	3
);
