<?php
/**
 * The ready mark: people who cannot publish do not go to the block editor, they
 * mark the text as ready for editing and somebody else moves it. Experimental.
 *
 * The mark is a post meta with the date when it was set, in UTC. A text without
 * it is still being written. The post status is the same in both cases.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const READY_META = '_quevedo_ready';

/**
 * Whether the current user moves texts to editing, instead of marking them as ready.
 */
function can_move_to_editing() {
	return current_user_can( 'publish_posts' );
}

/**
 * Returns the date when a text was marked as ready for editing, in UTC.
 *
 * @param int $post_id Post ID.
 * @return string Empty if it is not ready.
 */
function get_ready_date( $post_id ) {
	return (string) get_post_meta( $post_id, READY_META, true );
}

/**
 * Returns the URL that asks before going on writing a text that is ready.
 *
 * @param int $post_id Post ID.
 */
function get_resume_url( $post_id ) {
	return add_query_arg( 'resume', $post_id, get_room_url() );
}

/**
 * Returns how many texts are waiting for the current user to move them to editing.
 */
function count_ready_texts() {
	if ( ! can_move_to_editing() ) {
		return 0;
	}
	$ready = array_filter( get_texts_in_writing(), fn( $post ) => '' !== get_ready_date( $post->ID ) );
	return count( $ready );
}

/**
 * Puts the texts that are ready first, those that have waited longest at the top.
 *
 * @param \WP_Post[] $texts Texts.
 * @return \WP_Post[]
 */
function put_ready_first( $texts ) {
	$ready = array();
	$rest  = array();
	foreach ( $texts as $post ) {
		if ( '' !== get_ready_date( $post->ID ) ) {
			$ready[] = $post;
		} else {
			$rest[] = $post;
		}
	}
	usort( $ready, fn( $a, $b ) => strcmp( get_ready_date( $a->ID ), get_ready_date( $b->ID ) ) );
	return array_merge( $ready, $rest );
}

add_action(
	'admin_post_quevedo_ready',
	function () {
		$post_id = check_text_action( 'quevedo_ready', 'edit_post' );
		stop_if_locked( $post_id );
		if ( ! is_in_writing( $post_id ) ) {
			wp_die( esc_html__( 'This text is no longer in the Writing Room.', 'quevedo' ) );
		}
		// If it was already ready, it keeps its date.
		add_post_meta( $post_id, READY_META, current_time( 'mysql', true ), true );
		// Nobody is writing in it now, so others do not have to wait for the lock to expire.
		delete_post_meta( $post_id, '_edit_lock' );
		wp_safe_redirect( get_room_url() );
		exit;
	}
);

add_action(
	'admin_post_quevedo_resume',
	function () {
		$post_id = check_text_action( 'quevedo_resume', 'edit_post' );
		stop_if_locked( $post_id );
		delete_post_meta( $post_id, READY_META );
		wp_safe_redirect( get_writer_url( $post_id ) );
		exit;
	}
);

// Opening a text that is ready asks first.
add_action(
	'load-toplevel_page_quevedo-writer',
	function () {
		$post_id = absint( filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT ) );
		if ( $post_id && is_in_writing( $post_id ) && '' !== get_ready_date( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
			wp_safe_redirect( get_resume_url( $post_id ) );
			exit;
		}
	}
);

// An editor left open in another tab cannot change a text that is ready.
add_filter(
	'rest_pre_insert_post',
	function ( $prepared_post ) {
		if ( is_wp_error( $prepared_post ) || ! isset( $_SERVER['HTTP_X_QUEVEDO_WRITER'] ) || empty( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		if ( '' === get_ready_date( $prepared_post->ID ) ) {
			return $prepared_post;
		}
		return new \WP_Error(
			'quevedo_ready',
			__( 'This text is marked as ready for editing. To change it, open it from the Writing Room.', 'quevedo' ),
			array( 'status' => 409 )
		);
	},
	30
);

// The mark only makes sense in the writing stage. The trash keeps it, for "Undo".
add_action(
	'transition_post_status',
	function ( $new_status, $old_status, $post ) {
		if ( WRITING_STATUS === $old_status && ! in_array( $new_status, array( WRITING_STATUS, 'trash' ), true ) ) {
			delete_post_meta( $post->ID, READY_META );
		}
	},
	10,
	3
);

/**
 * Prints the dialog that asks before going on writing a text that is ready.
 */
function print_resume_dialog() {
	?>
	<dialog id="quevedo-resume" class="quevedo-dialog" aria-labelledby="quevedo-resume-title">
		<h2 id="quevedo-resume-title"><?php esc_html_e( 'This text is ready for editing', 'quevedo' ); ?></h2>
		<p><strong class="quevedo-dialog__name"></strong></p>
		<p><?php esc_html_e( 'If you keep writing, it will no longer be marked as ready.', 'quevedo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="quevedo_resume">
			<input type="hidden" name="text" value="">
			<input type="hidden" name="_wpnonce" value="">
			<div class="quevedo-dialog__actions">
				<button type="submit" class="button" formmethod="dialog"><?php esc_html_e( 'Cancel', 'quevedo' ); ?></button>
				<button type="submit" class="button button-primary" autofocus><?php esc_html_e( 'Keep writing', 'quevedo' ); ?></button>
			</div>
		</form>
	</dialog>
	<?php
}
