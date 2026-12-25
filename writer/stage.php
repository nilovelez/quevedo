<?php
/**
 * The writing stage: the status that marks a text as still being written, and
 * the only two ways out of it (review and trash).
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const WRITING_STATUS = 'quevedo-writing';

// Protected: only the people who can edit the text can see it.
register_post_status(
	WRITING_STATUS,
	array(
		'label'                     => __( 'In progress', 'quevedo' ),
		'protected'                 => true,
		'date_floating'             => true,
		'show_in_admin_all_list'    => false,
		// The list of posts gets its own link, see room.php.
		'show_in_admin_status_list' => false,
	)
);

/**
 * Whether a post is in the writing stage.
 *
 * @param int $post_id Post ID.
 */
function is_in_writing( $post_id ) {
	return 'post' === get_post_type( $post_id ) && WRITING_STATUS === get_post_status( $post_id );
}

// WordPress gives a permalink to every post that is not a draft, so the first
// words of the title would be fixed in it. Drop it when the text moves on.
add_filter(
	'wp_insert_post_data',
	function ( $data, $postarr ) {
		if ( ! empty( $postarr['ID'] ) && WRITING_STATUS !== $data['post_status'] && is_in_writing( $postarr['ID'] ) ) {
			$data['post_name'] = '';
		}
		return $data;
	},
	10,
	2
);

// WordPress refuses to save a post without title and content. In the writing
// stage, deleting everything has to be saved too, or the old text would come back.
add_filter(
	'wp_insert_post_empty_content',
	function ( $maybe_empty, $postarr ) {
		if ( ! $maybe_empty || empty( $postarr['ID'] ) ) {
			return $maybe_empty;
		}
		$is_restoring = isset( $postarr['post_status'] ) && WRITING_STATUS === $postarr['post_status'];
		return ! ( $is_restoring || is_in_writing( $postarr['ID'] ) );
	},
	10,
	2
);

// It is one way: a writer left open in another tab cannot change a text that has moved on.
add_filter(
	'rest_pre_insert_post',
	function ( $prepared_post ) {
		if ( ! isset( $_SERVER['HTTP_X_QUEVEDO_WRITER'] ) || empty( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		if ( 'auto-draft' === get_post_status( $prepared_post->ID ) || is_in_writing( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		return new \WP_Error(
			'quevedo_not_in_writing',
			__( 'This text is no longer in the Writing Room.', 'quevedo' ),
			array( 'status' => 409 )
		);
	}
);

// Texts restored from the trash go back to the writing stage.
add_filter(
	'wp_untrash_post_status',
	function ( $new_status, $post_id, $previous_status ) {
		return WRITING_STATUS === $previous_status ? WRITING_STATUS : $new_status;
	},
	10,
	3
);

/**
 * Goes back to the list if somebody else is writing in the text.
 *
 * @param int $post_id Post ID.
 */
function stop_if_locked( $post_id ) {
	if ( get_other_writer( $post_id ) ) {
		wp_safe_redirect( get_locked_url( $post_id ) );
		exit;
	}
}

/**
 * Checks the request of an action on a text in the writing stage.
 *
 * @param string $action     Action name, used in the nonce.
 * @param string $capability Capability needed on the text.
 * @return int Post ID.
 */
function check_text_action( $action, $capability ) {
	$post_id = isset( $_REQUEST['text'] ) ? absint( $_REQUEST['text'] ) : 0;
	check_admin_referer( $action . '_' . $post_id );
	if ( ! $post_id || ! current_user_can( $capability, $post_id ) ) {
		wp_die( esc_html__( 'You can’t edit this text.', 'quevedo' ) );
	}
	return $post_id;
}

// The way out: the text becomes a normal draft and opens in the block editor.
add_action(
	'admin_post_quevedo_review',
	function () {
		$post_id = check_text_action( 'quevedo_review', 'edit_post' );
		if ( ! can_move_to_editing() ) {
			wp_die( esc_html__( 'You can’t move this text to editing.', 'quevedo' ) );
		}
		if ( is_in_writing( $post_id ) ) {
			stop_if_locked( $post_id );
			$result = wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'draft',
				),
				true
			);
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ) );
			}
		}
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $post_id . '&quevedo-moved=1' ) );
		exit;
	}
);

// The block editor opens with the settings of the post.
add_action(
	'enqueue_block_editor_assets',
	function () {
		global $pagenow;
		if ( 'post.php' !== $pagenow || null === filter_input( INPUT_GET, 'quevedo-moved' ) ) {
			return;
		}
		wp_enqueue_script(
			'quevedo-post-settings',
			plugin_dir_url( __FILE__ ) . 'post-settings.js',
			array( 'wp-data', 'wp-dom-ready', 'wp-edit-post', 'wp-preferences' ),
			filemtime( __DIR__ . '/post-settings.js' ),
			true
		);
	}
);

/**
 * Whether a post is in the trash and was in the writing stage before.
 *
 * @param int $post_id Post ID.
 */
function is_trashed_text( $post_id ) {
	return 'trash' === get_post_status( $post_id ) && WRITING_STATUS === get_post_meta( $post_id, '_wp_trash_meta_status', true );
}

/**
 * Moves a text to the trash, restores it or deletes it, if the user can do it.
 *
 * @param string $action  Action: "trash", "restore" or "delete".
 * @param int    $post_id Post ID.
 * @return bool Whether it was done.
 */
function apply_text_action( $action, $post_id ) {
	if ( ! current_user_can( 'delete_post', $post_id ) ) {
		return false;
	}
	if ( 'trash' === $action ) {
		return is_in_writing( $post_id ) && ! get_other_writer( $post_id ) && wp_trash_post( $post_id );
	}
	if ( ! is_trashed_text( $post_id ) ) {
		return false;
	}
	return (bool) ( 'restore' === $action ? wp_untrash_post( $post_id ) : wp_delete_post( $post_id, true ) );
}

add_action(
	'admin_post_quevedo_trash',
	function () {
		$post_id = check_text_action( 'quevedo_trash', 'delete_post' );
		stop_if_locked( $post_id );
		if ( ! apply_text_action( 'trash', $post_id ) ) {
			wp_die( esc_html__( 'The text couldn’t be moved to the Trash.', 'quevedo' ) );
		}
		wp_safe_redirect( add_query_arg( 'trashed', $post_id, get_room_url() ) );
		exit;
	}
);

add_action(
	'admin_post_quevedo_restore',
	function () {
		$post_id = check_text_action( 'quevedo_restore', 'delete_post' );
		if ( ! apply_text_action( 'restore', $post_id ) ) {
			wp_die( esc_html__( 'The text couldn’t be restored.', 'quevedo' ) );
		}
		wp_safe_redirect( add_query_arg( 'untrashed', 1, get_room_url() ) );
		exit;
	}
);

add_action(
	'admin_post_quevedo_delete',
	function () {
		$post_id = check_text_action( 'quevedo_delete', 'delete_post' );
		if ( ! apply_text_action( 'delete', $post_id ) ) {
			wp_die( esc_html__( 'The text couldn’t be deleted.', 'quevedo' ) );
		}
		wp_safe_redirect( add_query_arg( 'deleted', 1, get_room_url( 'trash' ) ) );
		exit;
	}
);

/**
 * Turns the texts of the current site into drafts. Without the plugin, WordPress
 * does not know the writing status and would not show them anywhere.
 */
function release_texts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One time, on deactivation.
	$post_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_status = %s", WRITING_STATUS ) );
	foreach ( $post_ids as $post_id ) {
		// Directly in the database, to keep the date of the last edit.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One time, on deactivation.
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_status' => 'draft',
				'post_name'   => '',
			),
			array( 'ID' => $post_id )
		);
		clean_post_cache( (int) $post_id );
	}
	// Also those in the trash.
	delete_metadata( 'post', 0, READY_META, '', true );
}

register_deactivation_hook(
	dirname( __DIR__ ) . '/quevedo.php',
	function ( $network_wide ) {
		if ( ! is_multisite() || ! $network_wide ) {
			release_texts();
			return;
		}
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( $site_id );
			release_texts();
			restore_current_blog();
		}
	}
);
