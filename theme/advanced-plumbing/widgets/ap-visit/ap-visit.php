<?php
/*
Widget Name: AP Visit
Description: Map with the company summary, address, phone, hours and license. Shown above the footer on every page.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Visit_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-visit',
			__( 'AP Visit', 'advanced-plumbing' ),
			array( 'description' => __( 'Map, company summary and contact details. Address, phone, hours and license come from Customizer, Business details.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'eyebrow'    => array(
				'type'    => 'text',
				'label'   => __( 'Small line above the heading', 'advanced-plumbing' ),
				'default' => __( 'Visit or call us', 'advanced-plumbing' ),
			),
			'title'      => array(
				'type'    => 'text',
				'label'   => __( 'Heading', 'advanced-plumbing' ),
				'default' => __( 'Advanced Plumbing & Drain', 'advanced-plumbing' ),
			),
			'text'       => array(
				'type'  => 'textarea',
				'rows'  => 5,
				'label' => __( 'Text', 'advanced-plumbing' ),
			),
			'map_embed'  => array(
				'type'        => 'text',
				'label'       => __( 'Google Maps embed link', 'advanced-plumbing' ),
				'description' => __( 'In Google Maps: Share, Embed a map, then copy only the link inside src="...".', 'advanced-plumbing' ),
			),
			'details'    => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show address, phone, hours and license', 'advanced-plumbing' ),
				'default' => true,
			),
			'directions' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show the "Get directions" link', 'advanced-plumbing' ),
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

siteorigin_widget_register( 'ap-visit', __FILE__, 'AP_Visit_Widget' );
