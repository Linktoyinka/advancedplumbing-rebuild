<?php
/*
Widget Name: AP Open Position
Description: Job opening with title, location and description.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Open_Position_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-open-position',
			__( 'AP Open Position', 'advanced-plumbing' ),
			array( 'description' => __( 'Job opening with title, location and description.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title'    => array(
				'type'  => 'text',
				'label' => __( 'Job title', 'advanced-plumbing' ),
			),
			'location' => array(
				'type'  => 'text',
				'label' => __( 'Location', 'advanced-plumbing' ),
			),
			'text'     => array(
				'type'  => 'tinymce',
				'label' => __( 'Description', 'advanced-plumbing' ),
				'rows'  => 10,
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

siteorigin_widget_register( 'ap-open-position', __FILE__, 'AP_Open_Position_Widget' );
