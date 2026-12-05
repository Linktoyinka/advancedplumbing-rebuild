<?php
/**
 * Advanced Plumbing theme.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

define( 'AP_VERSION', '1.0.0' );
define( 'AP_DIR', get_template_directory() );
define( 'AP_URI', get_template_directory_uri() );

require AP_DIR . '/inc/setup.php';
require AP_DIR . '/inc/customizer.php';
require AP_DIR . '/inc/template-tags.php';
require AP_DIR . '/inc/assets.php';
require AP_DIR . '/inc/seo.php';
require AP_DIR . '/inc/page-builder.php';
require AP_DIR . '/inc/reviews.php';
require AP_DIR . '/inc/contact-form.php';
