<?php
/**
 * The post lock tells people apart, but not the devices of the same person. This
 * notices that a text has changed since it was opened, for example on the phone,
 * so that an old copy left open somewhere else is not saved over it. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns a code that changes with the title or the content of a text.
 *
 * @param int $post_id Post ID.
 */
function get_text_version( $post_id ) {
	$post = get_post( $post_id );
	return $post ? md5( $post->post_title . "\n" . $post->post_content ) : '';
}

add_action(
	'rest_api_init',
	function () {
		register_rest_field(
			'post',
			'quevedo_version',
			array(
				'get_callback' => fn( $post ) => get_text_version( $post['id'] ),
				'schema'       => array(
					'description' => __( 'Code that changes with the title or the content.', 'quevedo' ),
					'type'        => 'string',
					'context'     => array( 'edit' ),
					'readonly'    => true,
				),
			)
		);
	}
);

// After the checks of the writing stage and the lock, which are more important.
add_filter(
	'rest_pre_insert_post',
	function ( $prepared_post ) {
		if ( is_wp_error( $prepared_post ) || empty( $_SERVER['HTTP_X_QUEVEDO_VERSION'] ) || empty( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		$version = sanitize_key( wp_unslash( $_SERVER['HTTP_X_QUEVEDO_VERSION'] ) );
		if ( get_text_version( $prepared_post->ID ) === $version ) {
			return $prepared_post;
		}
		return new \WP_Error(
			'quevedo_changed',
			__( 'This text has changed somewhere else.', 'quevedo' ),
			array( 'status' => 409 )
		);
	},
	30
);

// An open editor asks from time to time if it still has the latest version.
add_filter(
	'heartbeat_received',
	function ( $response, $data ) {
		$post_id = absint( $data['quevedo-version'] ?? 0 );
		if ( $post_id && current_user_can( 'edit_post', $post_id ) ) {
			$response['quevedo-version'] = get_text_version( $post_id );
		}
		return $response;
	},
	10,
	2
);
