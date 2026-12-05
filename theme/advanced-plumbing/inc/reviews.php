<?php
/**
 * Google reviews kept in WordPress (Reviews menu), shown by the "AP Google Reviews" widget.
 * No third-party review script is loaded.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'ap_review',
			array(
				'labels'        => array(
					'name'          => __( 'Reviews', 'advanced-plumbing' ),
					'singular_name' => __( 'Review', 'advanced-plumbing' ),
					'add_new_item'  => __( 'Add review', 'advanced-plumbing' ),
					'edit_item'     => __( 'Edit review', 'advanced-plumbing' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'menu_icon'     => 'dashicons-star-filled',
				'menu_position' => 25,
				'supports'      => array( 'title', 'editor', 'page-attributes' ),
				'enter_title_here' => __( 'Reviewer name', 'advanced-plumbing' ),
			)
		);
	}
);

add_filter(
	'enter_title_here',
	fn( $t, $post ) => 'ap_review' === $post->post_type ? __( 'Reviewer name', 'advanced-plumbing' ) : $t,
	10,
	2
);

add_action(
	'add_meta_boxes_ap_review',
	function () {
		add_meta_box(
			'ap-review',
			__( 'Review details', 'advanced-plumbing' ),
			function ( $post ) {
				wp_nonce_field( 'ap_review', 'ap_review_nonce' );
				$rating = (int) get_post_meta( $post->ID, '_ap_rating', true );
				$rating = $rating ? $rating : 5;
				$source = get_post_meta( $post->ID, '_ap_source', true );
				echo '<p><label>' . esc_html__( 'Stars', 'advanced-plumbing' ) . ' <select name="ap_rating">';
				for ( $i = 5; $i >= 1; $i-- ) {
					echo '<option value="' . (int) $i . '"' . selected( $rating, $i, false ) . '>' . (int) $i . '</option>';
				}
				echo '</select></label></p>';
				echo '<p><label>' . esc_html__( 'Source', 'advanced-plumbing' ) . ' <input type="text" name="ap_source" value="' . esc_attr( $source ? $source : 'Google' ) . '"></label></p>';
			},
			'side'
		);
	}
);

add_action(
	'save_post_ap_review',
	function ( $post_id ) {
		if ( ! isset( $_POST['ap_review_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ap_review_nonce'] ), 'ap_review' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_ap_rating', max( 1, min( 5, (int) ( $_POST['ap_rating'] ?? 5 ) ) ) );
		update_post_meta( $post_id, '_ap_source', sanitize_text_field( wp_unslash( $_POST['ap_source'] ?? 'Google' ) ) );
	}
);
