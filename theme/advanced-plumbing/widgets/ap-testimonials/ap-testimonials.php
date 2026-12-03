<?php
/*
Widget Name: AP Testimonials
Description: Customer quotes in a slider, two at a time on wide screens.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Testimonials_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-testimonials',
			__( 'AP Testimonials', 'advanced-plumbing' ),
			array( 'description' => __( 'Customer quotes in a slider.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title'        => array(
				'type'    => 'text',
				'label'   => __( 'Title', 'advanced-plumbing' ),
				'default' => __( 'Testimonials', 'advanced-plumbing' ),
			),
			'testimonials' => array(
				'type'       => 'repeater',
				'label'      => __( 'Testimonials', 'advanced-plumbing' ),
				'item_name'  => __( 'Testimonial', 'advanced-plumbing' ),
				'item_label' => array(
					'selector'     => "[id*='author']",
					'update_event' => 'change',
					'value_method' => 'val',
				),
				'fields'     => array(
					'quote'  => array(
						'type'  => 'textarea',
						'label' => __( 'Quote (leave an empty line between paragraphs)', 'advanced-plumbing' ),
						'rows'  => 8,
					),
					'author' => array(
						'type'  => 'text',
						'label' => __( 'Who said it', 'advanced-plumbing' ),
					),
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

siteorigin_widget_register( 'ap-testimonials', __FILE__, 'AP_Testimonials_Widget' );
