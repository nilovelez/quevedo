<?php
/**
 * The writing room: the list of texts being written, and the confirmation to
 * move one of them to the block editor. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the URL of the writing room.
 */
function get_room_url() {
	return admin_url( 'admin.php?page=quevedo-writer' );
}

/**
 * Returns the URL that opens a text in the writing editor.
 *
 * @param int|string $post_id Post ID, or "new" for an empty text.
 */
function get_writer_url( $post_id = 'new' ) {
	return add_query_arg( 'post', $post_id, get_room_url() );
}

/**
 * Returns the URL that asks for confirmation to move a text to the block editor.
 *
 * @param int $post_id Post ID.
 */
function get_review_url( $post_id ) {
	return add_query_arg( 'review', $post_id, get_room_url() );
}

/**
 * Returns the URL of an action on a text.
 *
 * @param string $action  Action name.
 * @param int    $post_id Post ID.
 */
function get_text_action_url( $action, $post_id ) {
	$url = add_query_arg(
		array(
			'action' => $action,
			'text'   => $post_id,
		),
		admin_url( 'admin-post.php' )
	);
	return wp_nonce_url( $url, $action . '_' . $post_id );
}

/**
 * Returns the texts in the writing stage that the current user can edit, the
 * last edited first.
 *
 * @return \WP_Post[]
 */
function get_texts_in_writing() {
	$args = array(
		'post_type'   => 'post',
		'post_status' => WRITING_STATUS,
		'numberposts' => -1,
		'orderby'     => 'modified',
		'order'       => 'DESC',
	);
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		$args['author'] = get_current_user_id();
	}
	return get_posts( $args );
}

/**
 * Returns the text of a post without any markup.
 *
 * @param \WP_Post $post Post.
 */
function get_plain_text( $post ) {
	$text = preg_replace( '/<br\s*\/?>/i', ' ', $post->post_content );
	return html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Returns the title of a text, or its first words if it has no title.
 *
 * @param \WP_Post $post Post.
 */
function get_text_name( $post ) {
	if ( '' !== trim( $post->post_title ) ) {
		return $post->post_title;
	}
	$first_words = wp_trim_words( get_plain_text( $post ), 8, '…' );
	return '' !== $first_words ? $first_words : __( '(empty text)', 'quevedo' );
}

// The list of posts does not show these texts, but says where they are.
add_filter(
	'views_edit-post',
	function ( $views ) {
		$count = count( get_texts_in_writing() );
		if ( ! $count ) {
			return $views;
		}
		$link = sprintf(
			'<a href="%s">%s <span class="count">(%s)</span></a>',
			esc_url( get_room_url() ),
			esc_html__( 'In writing', 'quevedo' ),
			esc_html( number_format_i18n( $count ) )
		);

		// Next to the drafts, or before the trash if there are none.
		$new_views = array();
		foreach ( $views as $key => $view ) {
			if ( 'trash' === $key && ! isset( $new_views[ WRITING_STATUS ] ) ) {
				$new_views[ WRITING_STATUS ] = $link;
			}
			$new_views[ $key ] = $view;
			if ( 'draft' === $key ) {
				$new_views[ WRITING_STATUS ] = $link;
			}
		}
		$new_views[ WRITING_STATUS ] ??= $link;
		return $new_views;
	}
);

// A direct link to the block editor asks first, because it is one way.
add_action(
	'load-post.php',
	function () {
		$post_id = absint( filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT ) );
		if ( 'edit' === filter_input( INPUT_GET, 'action' ) && $post_id && is_in_writing( $post_id ) ) {
			wp_safe_redirect( get_review_url( $post_id ) );
			exit;
		}
	}
);

/**
 * Prints the list of texts being written.
 */
function print_room() {
	$texts      = get_texts_in_writing();
	$trashed_id = absint( filter_input( INPUT_GET, 'trashed', FILTER_VALIDATE_INT ) );
	?>
	<div class="wrap quevedo-room">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Writing Room', 'quevedo' ); ?></h1>
		<a href="<?php echo esc_url( get_writer_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Write', 'quevedo' ); ?></a>
		<hr class="wp-header-end">

		<?php if ( $trashed_id && 'trash' === get_post_status( $trashed_id ) && current_user_can( 'delete_post', $trashed_id ) ) : ?>
			<div class="notice notice-success"><p>
				<?php esc_html_e( 'Text moved to the Trash.', 'quevedo' ); ?>
				<a href="<?php echo esc_url( get_text_action_url( 'quevedo_restore', $trashed_id ) ); ?>"><?php esc_html_e( 'Undo', 'quevedo' ); ?></a>
			</p></div>
		<?php endif; ?>

		<?php if ( ! $texts ) : ?>
			<p><?php esc_html_e( 'You are not writing anything right now.', 'quevedo' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'The texts you are still writing. When one is finished, review it to move it to Posts.', 'quevedo' ); ?></p>
			<ul class="quevedo-room__texts">
				<?php array_map( __NAMESPACE__ . '\print_text', $texts ); ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Prints one text of the list.
 *
 * @param \WP_Post $post Post.
 */
function print_text( $post ) {
	$words   = preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\p{M}\'’-]*/u', get_plain_text( $post ) );
	$details = array(
		/* translators: %s: time since the last edit, like "5 minutes". */
		sprintf( __( 'Edited %s ago', 'quevedo' ), human_time_diff( get_post_timestamp( $post, 'modified' ) ) ),
		/* translators: %s: number of words. */
		sprintf( _n( '%s word', '%s words', $words, 'quevedo' ), number_format_i18n( $words ) ),
	);
	if ( get_current_user_id() !== (int) $post->post_author ) {
		$details[] = get_the_author_meta( 'display_name', $post->post_author );
	}
	?>
	<li class="quevedo-room__text">
		<a class="quevedo-room__open" href="<?php echo esc_url( get_writer_url( $post->ID ) ); ?>">
			<strong><?php echo esc_html( get_text_name( $post ) ); ?></strong>
			<span><?php echo esc_html( implode( ' · ', array_filter( $details ) ) ); ?></span>
		</a>
		<span class="quevedo-room__actions">
			<a href="<?php echo esc_url( get_review_url( $post->ID ) ); ?>"><?php esc_html_e( 'Review and publish', 'quevedo' ); ?></a>
			<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
				<a class="submitdelete" href="<?php echo esc_url( get_text_action_url( 'quevedo_trash', $post->ID ) ); ?>"><?php esc_html_e( 'Trash', 'quevedo' ); ?></a>
			<?php endif; ?>
		</span>
	</li>
	<?php
}

/**
 * Prints the confirmation to move a text to the block editor.
 *
 * @param int $post_id Post ID.
 */
function print_review_confirmation( $post_id ) {
	if ( ! current_user_can( 'edit_post', $post_id ) || ! is_in_writing( $post_id ) ) {
		wp_die( esc_html__( 'This text is not in the writing stage.', 'quevedo' ) );
	}
	?>
	<div class="wrap quevedo-room">
		<h1><?php esc_html_e( 'Have you finished writing?', 'quevedo' ); ?></h1>
		<p class="quevedo-room__name"><strong><?php echo esc_html( get_text_name( get_post( $post_id ) ) ); ?></strong></p>
		<p><?php esc_html_e( 'The text will move to Posts as a draft and open in the WordPress editor, where you can add images and categories, and publish it.', 'quevedo' ); ?></p>
		<p><?php esc_html_e( 'You will not be able to open it here again.', 'quevedo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="quevedo_review">
			<input type="hidden" name="text" value="<?php echo esc_attr( $post_id ); ?>">
			<?php wp_nonce_field( 'quevedo_review_' . $post_id ); ?>
			<button class="button button-primary"><?php esc_html_e( 'Review and publish', 'quevedo' ); ?></button>
			<a class="button" href="<?php echo esc_url( get_writer_url( $post_id ) ); ?>"><?php esc_html_e( 'Keep writing', 'quevedo' ); ?></a>
		</form>
	</div>
	<?php
}
