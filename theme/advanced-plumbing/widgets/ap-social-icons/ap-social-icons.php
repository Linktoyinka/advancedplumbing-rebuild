<?php
/*
Widget Name: AP Social Icons
Description: Yelp, Facebook and LinkedIn links. The addresses are set once in Customize > Business details.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Social_Icons_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-social-icons',
			__( 'AP Social Icons', 'advanced-plumbing' ),
			array( 'description' => __( 'Yelp, Facebook and LinkedIn links (set in Customize > Business details).', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title' => array(
				'type'  => 'text',
				'label' => __( 'Title (optional)', 'advanced-plumbing' ),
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

siteorigin_widget_register( 'ap-social-icons', __FILE__, 'AP_Social_Icons_Widget' );
