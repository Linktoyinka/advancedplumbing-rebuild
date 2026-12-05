<?php
/*
Widget Name: AP Hero Slider
Description: Full-width photo slider with a heading and a call button, for the top of the home page.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Hero_Slider_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-hero-slider',
			__( 'AP Hero Slider', 'advanced-plumbing' ),
			array( 'description' => __( 'Full-width photo slider with a heading and a call button.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'slides'      => array(
				'type'       => 'repeater',
				'label'      => __( 'Slides', 'advanced-plumbing' ),
				'item_name'  => __( 'Slide', 'advanced-plumbing' ),
				'item_label' => array( 'selector' => "[id*='alt']", 'update_event' => 'change', 'value_method' => 'val' ),
				'fields'     => array(
					'image' => array(
						'type'    => 'media',
						'label'   => __( 'Photo (1920 x 660 works best)', 'advanced-plumbing' ),
						'library' => 'image',
					),
					'alt'   => array(
						'type'  => 'text',
						'label' => __( 'Photo description (alt text)', 'advanced-plumbing' ),
					),
				),
			),
			'eyebrow'     => array(
				'type'  => 'text',
				'label' => __( 'Small line above the heading', 'advanced-plumbing' ),
			),
			'title'       => array(
				'type'  => 'text',
				'label' => __( 'Heading', 'advanced-plumbing' ),
			),
			'text'        => array(
				'type'  => 'textarea',
				'rows'  => 3,
				'label' => __( 'Text under the heading', 'advanced-plumbing' ),
			),
			'button_text' => array(
				'type'  => 'text',
				'label' => __( 'Button text', 'advanced-plumbing' ),
			),
			'button_url'  => array(
				'type'  => 'link',
				'label' => __( 'Button link (for example tel:+14157444944)', 'advanced-plumbing' ),
			),
			'booking'     => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the "Book online" button next to it', 'advanced-plumbing' ),
				'default' => true,
			),
			'rating'      => array(
				'type'  => 'text',
				'label' => __( 'Rating line (for example 480 Google reviews); empty hides the stars', 'advanced-plumbing' ),
			),
			'points'      => array(
				'type'       => 'repeater',
				'label'      => __( 'Short points under the buttons', 'advanced-plumbing' ),
				'item_name'  => __( 'Point', 'advanced-plumbing' ),
				'item_label' => array( 'selector' => "[id*='text']", 'update_event' => 'change', 'value_method' => 'val' ),
				'fields'     => array(
					'text' => array(
						'type'  => 'text',
						'label' => __( 'Text', 'advanced-plumbing' ),
					),
				),
			),
			'interval'    => array(
				'type'        => 'number',
				'label'       => __( 'Seconds per slide (0 = no autoplay)', 'advanced-plumbing' ),
				'default'     => 6,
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

siteorigin_widget_register( 'ap-hero-slider', __FILE__, 'AP_Hero_Slider_Widget' );
