<?php
/*
Widget Name: AP Service Cards
Description: Photo cards for services, each with a title, short text and a link.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Service_Cards_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-service-cards',
			__( 'AP Service Cards', 'advanced-plumbing' ),
			array( 'description' => __( 'Photo cards with a title, text and link.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'cards'     => array(
				'type'       => 'repeater',
				'label'      => __( 'Cards', 'advanced-plumbing' ),
				'item_name'  => __( 'Card', 'advanced-plumbing' ),
				'item_label' => array( 'selector' => "[id*='title']", 'update_event' => 'change', 'value_method' => 'val' ),
				'fields'     => array(
					'image' => array(
						'type'    => 'media',
						'label'   => __( 'Photo', 'advanced-plumbing' ),
						'library' => 'image',
					),
					'title' => array(
						'type'  => 'text',
						'label' => __( 'Title', 'advanced-plumbing' ),
					),
					'text'  => array(
						'type'  => 'textarea',
						'rows'  => 4,
						'label' => __( 'Text', 'advanced-plumbing' ),
					),
					'url'   => array(
						'type'  => 'link',
						'label' => __( 'Link', 'advanced-plumbing' ),
					),
				),
			),
			'link_text' => array(
				'type'    => 'text',
				'label'   => __( 'Link text', 'advanced-plumbing' ),
				'default' => __( 'Learn more', 'advanced-plumbing' ),
			),
			'columns'   => array(
				'type'    => 'select',
				'label'   => __( 'Cards per row', 'advanced-plumbing' ),
				'default' => '3',
				'options' => array(
					'2' => '2',
					'3' => '3',
					'4' => '4',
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

siteorigin_widget_register( 'ap-service-cards', __FILE__, 'AP_Service_Cards_Widget' );
