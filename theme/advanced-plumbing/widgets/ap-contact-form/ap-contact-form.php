<?php
/*
Widget Name: AP Contact Form
Description: Contact form (name, email, phone, how you heard about us, message, opt-in). Messages go to the admin email and are kept under Messages.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Contact_Form_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-contact-form',
			__( 'AP Contact Form', 'advanced-plumbing' ),
			array( 'description' => __( 'Contact form; messages go to the admin email and are kept under Messages.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		return array(
			'title'   => array(
				'type'  => 'text',
				'label' => __( 'Title (optional)', 'advanced-plumbing' ),
			),
			'light'   => array(
				'type'        => 'checkbox',
				'label'       => __( 'White labels (for a coloured background)', 'advanced-plumbing' ),
				'description' => __( 'Set the background under Widget Styles, then tick this so the labels stay readable.', 'advanced-plumbing' ),
				'default'     => false,
			),
			'button'  => array(
				'type'    => 'text',
				'label'   => __( 'Button text', 'advanced-plumbing' ),
				'default' => __( 'Submit', 'advanced-plumbing' ),
			),
			'consent' => array(
				'type'    => 'tinymce',
				'label'   => __( 'Opt-in notice', 'advanced-plumbing' ),
				'rows'    => 6,
				'default' => 'I agree to the privacy policy. By submitting this form and signing up for texts, you consent to receive customer care and marketing messages from Advanced Plumbing &amp; Drain at the number provided, including messages sent by an autodialer. Consent is not a condition of purchase. Msg &amp; data rates may apply. Msg frequency varies. Unsubscribe at any time by replying STOP or clicking the unsubscribe link (where available). Reply HELP for help. Review our <a href="/privacy-policy/">Privacy Policy here</a>.',
			),
			'thanks'  => array(
				'type'    => 'text',
				'label'   => __( 'Message after sending', 'advanced-plumbing' ),
				'default' => __( 'Thank you. We will get back to you shortly. For an emergency, please call us.', 'advanced-plumbing' ),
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

siteorigin_widget_register( 'ap-contact-form', __FILE__, 'AP_Contact_Form_Widget' );
