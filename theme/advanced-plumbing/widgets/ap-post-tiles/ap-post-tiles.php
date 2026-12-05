<?php
/*
Widget Name: AP Post Tiles
Description: Grid of the latest blog posts with photos, with page links when there are more.
Author: Abdullahi Afolabi
*/

defined( 'ABSPATH' ) || exit;

class AP_Post_Tiles_Widget extends SiteOrigin_Widget {
	public function __construct() {
		parent::__construct(
			'ap-post-tiles',
			__( 'AP Post Tiles', 'advanced-plumbing' ),
			array( 'description' => __( 'Grid of the latest blog posts.', 'advanced-plumbing' ) ),
			array(),
			false,
			__DIR__
		);
	}

	public function get_widget_form() {
		$cats = array( '' => __( 'All categories', 'advanced-plumbing' ) );
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
			$cats[ $c->term_id ] = $c->name;
		}
		return array(
			'title'      => array(
				'type'  => 'text',
				'label' => __( 'Title (optional)', 'advanced-plumbing' ),
			),
			'count'      => array(
				'type'    => 'number',
				'label'   => __( 'Posts per page', 'advanced-plumbing' ),
				'default' => 12,
			),
			'category'   => array(
				'type'    => 'select',
				'label'   => __( 'Category', 'advanced-plumbing' ),
				'options' => $cats,
			),
			'pagination' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show page links', 'advanced-plumbing' ),
				'default' => true,
			),
		);
	}

	public function get_template_variables( $instance, $args ) {
		$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$q     = array(
			'post_type'           => 'post',
			'posts_per_page'      => max( 1, (int) ( $instance['count'] ?? 12 ) ),
			'paged'               => ! empty( $instance['pagination'] ) ? $paged : 1,
			'ignore_sticky_posts' => true,
		);
		if ( ! empty( $instance['category'] ) ) {
			$q['cat'] = (int) $instance['category'];
		}
		return array(
			'posts_query' => new WP_Query( $q ),
			'paged'       => $paged,
		);
	}

	public function get_template_name( $instance ) {
		return 'default';
	}

	public function get_style_name( $instance ) {
		return false;
	}
}

siteorigin_widget_register( 'ap-post-tiles', __FILE__, 'AP_Post_Tiles_Widget' );
