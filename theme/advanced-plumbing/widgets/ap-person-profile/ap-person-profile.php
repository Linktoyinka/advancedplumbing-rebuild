<?php
/*
Widget Name: AP Person Profile
Description: Team member card with photo, name, role and a short description.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Person_Profile_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-person-profile',
			__( 'AP Person Profile', 'advanced-plumbing' ),
			array( 'description' => __( 'Team member card with photo, name and role.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'image'       => array(
				'type'    => 'media',
				'label'   => __( 'Photo', 'advanced-plumbing' ),
				'library' => 'image',
			),
			'name'        => array(
				'type'  => 'text',
				'label' => __( 'Name', 'advanced-plumbing' ),
			),
			'label'       => array(
				'type'  => 'text',
				'label' => __( 'Role', 'advanced-plumbing' ),
			),
			'description' => array(
				'type'  => 'tinymce',
				'label' => __( 'Description', 'advanced-plumbing' ),
				'rows'  => 6,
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

siteorigin_widget_register( 'ap-person-profile', __FILE__, 'AP_Person_Profile_Widget' );
