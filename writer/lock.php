<?php
/**
 * Only one person writes in a text at a time. It uses the post lock included in
 * WordPress, the same one that the block editor and the list of posts use.
 * Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the name of the other person who is writing in a text.
 *
 * @param int $post_id Post ID.
 * @return string Empty if nobody else is.
 */
function get_other_writer( $post_id ) {
	if ( ! function_exists( 'wp_check_post_lock' ) ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
	}
	$user_id = wp_check_post_lock( $post_id );
	return $user_id ? get_the_author_meta( 'display_name', $user_id ) : '';
}

/**
 * Returns the URL that takes over a text and opens it in the writing editor.
 *
 * @param int $post_id Post ID.
 */
function get_take_over_url( $post_id ) {
	return wp_nonce_url( add_query_arg( 'take-over', 1, get_writer_url( $post_id ) ), 'lock-post_' . $post_id );
}

// Before opening a text, check that nobody else is writing in it.
add_action(
	'load-toplevel_page_quevedo-writer',
	function () {
		$post_id = absint( filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT ) );
		if ( ! $post_id || ! is_in_writing( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( filter_input( INPUT_GET, 'take-over' ) ) {
			check_admin_referer( 'lock-post_' . $post_id );
			wp_set_post_lock( $post_id );
			// Without the parameter, so that reloading the page does not take over again.
			wp_safe_redirect( get_writer_url( $post_id ) );
			exit;
		}
		if ( get_other_writer( $post_id ) ) {
			wp_safe_redirect( get_locked_url( $post_id ) );
			exit;
		}
	}
);

// Whoever loses the text must not save over the work of the person who took it over.
add_filter(
	'rest_pre_insert_post',
	function ( $prepared_post ) {
		if ( is_wp_error( $prepared_post ) || ! isset( $_SERVER['HTTP_X_QUEVEDO_WRITER'] ) || empty( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		$other_writer = get_other_writer( $prepared_post->ID );
		if ( ! $other_writer ) {
			return $prepared_post;
		}
		return new \WP_Error(
			'quevedo_locked',
			__( 'Somebody else is writing in this text.', 'quevedo' ),
			array(
				'status' => 409,
				'name'   => $other_writer,
			)
		);
	},
	20
);
