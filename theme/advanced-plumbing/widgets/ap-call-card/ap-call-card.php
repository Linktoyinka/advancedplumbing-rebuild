<?php
/*
Widget Name: AP Call Card
Description: Dark card with a heading, short points, the phone number and the booking button.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Call_Card_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-call-card',
			__( 'AP Call Card', 'advanced-plumbing' ),
			array( 'description' => __( 'Card with a heading, points, phone number and booking button.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title'   => array(
				'type'    => 'text',
				'label'   => __( 'Heading', 'advanced-plumbing' ),
				'default' => __( 'Plumbing emergency?', 'advanced-plumbing' ),
			),
			'text'    => array(
				'type'    => 'textarea',
				'rows'    => 3,
				'label'   => __( 'Text', 'advanced-plumbing' ),
				'default' => __( 'Call us any time, day or night.', 'advanced-plumbing' ),
			),
			'points'  => array(
				'type'       => 'repeater',
				'label'      => __( 'Points', 'advanced-plumbing' ),
				'item_name'  => __( 'Point', 'advanced-plumbing' ),
				'item_label' => array( 'selector' => "[id*='text']", 'update_event' => 'change', 'value_method' => 'val' ),
				'fields'     => array(
					'text' => array(
						'type'  => 'text',
						'label' => __( 'Text', 'advanced-plumbing' ),
					),
				),
			),
			'phone'   => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the phone number (set in Customizer, Business details)', 'advanced-plumbing' ),
				'default' => true,
			),
			'booking' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the "Book online" button', 'advanced-plumbing' ),
				'default' => true,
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

siteorigin_widget_register( 'ap-call-card', __FILE__, 'AP_Call_Card_Widget' );
