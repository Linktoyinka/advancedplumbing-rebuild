<?php
/*
Widget Name: AP Icon Box
Description: Small icon with a label and a line of text, such as the service area or phone number in the header.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Icon_Box_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-icon-box',
			__( 'AP Icon Box', 'advanced-plumbing' ),
			array( 'description' => __( 'Icon with a label and a line of text.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'icon'     => array(
				'type'    => 'select',
				'label'   => __( 'Icon', 'advanced-plumbing' ),
				'default' => 'building',
				'options' => array(
					'building' => __( 'Building', 'advanced-plumbing' ),
					'phone'    => __( 'Phone', 'advanced-plumbing' ),
					'pin'      => __( 'Map pin', 'advanced-plumbing' ),
					'calendar' => __( 'Calendar', 'advanced-plumbing' ),
				),
			),
			'title'    => array(
				'type'  => 'text',
				'label' => __( 'Small label', 'advanced-plumbing' ),
			),
			'subtitle' => array(
				'type'  => 'text',
				'label' => __( 'Main text', 'advanced-plumbing' ),
			),
			'url'      => array(
				'type'  => 'link',
				'label' => __( 'Link (optional, for example tel:+14157444944)', 'advanced-plumbing' ),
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

siteorigin_widget_register( 'ap-icon-box', __FILE__, 'AP_Icon_Box_Widget' );
