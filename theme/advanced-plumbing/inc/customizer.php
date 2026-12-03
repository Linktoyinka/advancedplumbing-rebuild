<?php
/**
 * Business details editable in Appearance > Customize > Business details.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defaults for every business setting.
 */
function ap_defaults() {
	return array(
		'ap_phone'          => '+14157444944',
		'ap_phone_display'  => '(415) 744-4944',
		'ap_service_area'   => 'San Francisco Bay Area',
		'ap_address'        => '3450 Sacramento St #204, San Francisco, CA 94118, United States',
		'ap_map_url'        => 'https://maps.app.goo.gl/YjjGMFGsbQwB9gKc8',
		'ap_license'        => '1009195',
		'ap_hours'          => 'Monday - Sunday: Open 24 hours',
		'ap_yelp'           => 'https://www.yelp.com/biz/advanced-plumbing-and-drain-san-francisco',
		'ap_facebook'       => 'https://www.facebook.com/people/Advanced-Plumbing-and-Drain-Inc/100068700451249/',
		'ap_linkedin'       => 'https://www.linkedin.com/company/advanced-plumbing-and-drain-inc/',
		'ap_booking_token'  => '7473192c062a48e8a839d4c07eba026c',
		'ap_booking_org'    => 'Advanced-Plumbing-and-Drain-Inc',
		'ap_video'          => '',
		'ap_video_poster'   => '',
		'ap_footer_text'    => 'Advanced Plumbing &amp; Drain, Inc. All rights reserved.',
		'ap_cta_title'      => 'Need a plumber in San Francisco today?',
		'ap_cta_text'       => 'Our team answers calls 24 hours a day, 7 days a week, with free estimates on every job.',
		'ap_header_bg'      => '',
		'ap_noindex'        => true,
	);
}

/**
 * Read a business setting with its default.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function ap_opt( $key ) {
	$d = ap_defaults();
	return get_theme_mod( $key, $d[ $key ] ?? '' );
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $c ) {
		$c->add_section(
			'ap_business',
			array(
				'title'    => __( 'Business details', 'advanced-plumbing' ),
				'priority' => 30,
			)
		);
		$fields = array(
			'ap_phone'         => array( __( 'Phone number for links (digits, with +1)', 'advanced-plumbing' ), 'text' ),
			'ap_phone_display' => array( __( 'Phone number as shown', 'advanced-plumbing' ), 'text' ),
			'ap_service_area'  => array( __( 'Service area', 'advanced-plumbing' ), 'text' ),
			'ap_address'       => array( __( 'Address', 'advanced-plumbing' ), 'text' ),
			'ap_map_url'       => array( __( 'Google Maps link', 'advanced-plumbing' ), 'url' ),
			'ap_license'       => array( __( 'License number', 'advanced-plumbing' ), 'text' ),
			'ap_hours'         => array( __( 'Opening hours', 'advanced-plumbing' ), 'text' ),
			'ap_yelp'          => array( __( 'Yelp page', 'advanced-plumbing' ), 'url' ),
			'ap_facebook'      => array( __( 'Facebook page', 'advanced-plumbing' ), 'url' ),
			'ap_linkedin'      => array( __( 'LinkedIn page', 'advanced-plumbing' ), 'url' ),
			'ap_booking_token' => array( __( 'Housecall Pro booking token', 'advanced-plumbing' ), 'text' ),
			'ap_booking_org'   => array( __( 'Housecall Pro organization name', 'advanced-plumbing' ), 'text' ),
			'ap_footer_text'   => array( __( 'Footer bottom line', 'advanced-plumbing' ), 'text' ),
			'ap_cta_title'     => array( __( 'Call-to-action band above the footer: heading (empty hides the band)', 'advanced-plumbing' ), 'text' ),
			'ap_cta_text'      => array( __( 'Call-to-action band: text', 'advanced-plumbing' ), 'text' ),
		);
		$d = ap_defaults();
		foreach ( $fields as $id => $f ) {
			$c->add_setting(
				$id,
				array(
					'default'           => $d[ $id ],
					'sanitize_callback' => 'url' === $f[1] ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$c->add_control(
				$id,
				array(
					'label'   => $f[0],
					'section' => 'ap_business',
					'type'    => $f[1],
				)
			);
		}

		foreach ( array(
			'ap_video'        => __( 'Brand video (shown by "Watch the video")', 'advanced-plumbing' ),
			'ap_video_poster' => __( 'Brand video poster image', 'advanced-plumbing' ),
			'ap_header_bg'    => __( 'Page title background image', 'advanced-plumbing' ),
		) as $id => $label ) {
			$c->add_setting( $id, array( 'sanitize_callback' => 'absint' ) );
			$c->add_control(
				new WP_Customize_Media_Control(
					$c,
					$id,
					array(
						'label'     => $label,
						'section'   => 'ap_business',
						'mime_type' => 'ap_video' === $id ? 'video' : 'image',
					)
				)
			);
		}

		$c->add_setting(
			'ap_noindex',
			array(
				'default'           => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		$c->add_control(
			'ap_noindex',
			array(
				'label'   => __( 'Hide this site from search engines', 'advanced-plumbing' ),
				'section' => 'ap_business',
				'type'    => 'checkbox',
			)
		);
	}
);
