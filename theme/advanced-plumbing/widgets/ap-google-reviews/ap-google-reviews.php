<?php
/*
Widget Name: AP Google Reviews
Description: Google rating summary and the reviews saved under Reviews in wp-admin. No outside script.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Google_Reviews_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-google-reviews',
			__( 'AP Google Reviews', 'advanced-plumbing' ),
			array( 'description' => __( 'Google rating summary and reviews (edit them under Reviews).', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title'      => array(
				'type'  => 'text',
				'label' => __( 'Title (optional)', 'advanced-plumbing' ),
			),
			'count'      => array(
				'type'    => 'number',
				'label'   => __( 'How many reviews to show', 'advanced-plumbing' ),
				'default' => 6,
			),
			'summary'    => array(
				'type'    => 'text',
				'label'   => __( 'Summary line', 'advanced-plumbing' ),
				'default' => __( '480 Google reviews', 'advanced-plumbing' ),
			),
			'review_url' => array(
				'type'    => 'link',
				'label'   => __( '"Write a review" link', 'advanced-plumbing' ),
				'default' => 'https://search.google.com/local/writereview?placeid=ChIJU1-Ztct_j4ARWwn9E-DJyQs',
			),
		);
	}

	public function get_template_variables( $instance, $args ) {
		return array(
			'reviews' => get_posts(
				array(
					'post_type'      => 'ap_review',
					'posts_per_page' => max( 1, (int) ( $instance['count'] ?? 6 ) ),
					'orderby'        => array(
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					),
					'no_found_rows'  => true,
				)
			),
		);
	}

	public function get_template_name( $instance ) {
		return 'default';
	}

	public function get_style_name( $instance ) {
		return false;
	}
}

siteorigin_widget_register( 'ap-google-reviews', __FILE__, 'AP_Google_Reviews_Widget' );
