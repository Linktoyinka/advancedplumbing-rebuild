<?php
/*
Widget Name: AP Booking Button
Description: Opens Housecall Pro online booking. Their script loads only when the button is clicked.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Booking_Button_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-booking-button',
			__( 'AP Booking Button', 'advanced-plumbing' ),
			array( 'description' => __( 'Opens Housecall Pro online booking.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'text'  => array(
				'type'    => 'text',
				'label'   => __( 'Button text', 'advanced-plumbing' ),
				'default' => __( 'Book online', 'advanced-plumbing' ),
			),
			'align' => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'advanced-plumbing' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'advanced-plumbing' ),
					'center' => __( 'Center', 'advanced-plumbing' ),
					'right'  => __( 'Right', 'advanced-plumbing' ),
					'full'   => __( 'Full width', 'advanced-plumbing' ),
				),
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

siteorigin_widget_register( 'ap-booking-button', __FILE__, 'AP_Booking_Button_Widget' );
