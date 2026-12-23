<?php
/**
 * The writing room: the list of texts being written, and the dialogs to move one
 * of them to the block editor or to take it over. Experimental.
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
 * Returns the URL that says that somebody else is writing in a text.
 *
 * @param int $post_id Post ID.
 */
function get_locked_url( $post_id ) {
	return add_query_arg( 'locked', $post_id, get_room_url() );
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
			wp_safe_redirect( get_other_writer( $post_id ) ? get_locked_url( $post_id ) : get_review_url( $post_id ) );
			exit;
		}
	}
);

/**
 * Prints the attributes of a link that opens a dialog about a text, see room.js.
 *
 * @param string   $dialog Dialog: "review" or "resume".
 * @param \WP_Post $post   Post.
 */
function print_dialog_attributes( $dialog, $post ) {
	$action = 'review' === $dialog ? get_way_out() : 'quevedo_resume';
	printf(
		' data-quevedo-dialog="%s" data-text="%s" data-nonce="%s" data-name="%s"',
		esc_attr( 'quevedo-' . $dialog ),
		esc_attr( $post->ID ),
		esc_attr( wp_create_nonce( $action . '_' . $post->ID ) ),
		esc_attr( get_text_name( $post ) )
	);
}

/**
 * Returns the action that finishes a text, which depends on who can publish.
 */
function get_way_out() {
	return can_move_to_editing() ? 'quevedo_review' : 'quevedo_ready';
}

/**
 * Prints the list of texts being written.
 */
function print_room() {
	$texts      = can_move_to_editing() ? put_ready_first( get_texts_in_writing() ) : get_texts_in_writing();
	$trashed_id = absint( filter_input( INPUT_GET, 'trashed', FILTER_VALIDATE_INT ) );
	?>
	<div class="wrap quevedo-room">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Writing Room', 'quevedo' ); ?></h1>
		<a href="<?php echo esc_url( get_writer_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Write', 'quevedo' ); ?></a>
		<?php if ( $texts ) : ?>
			<button type="button" class="button-link quevedo-room__help"><?php esc_html_e( 'How it works', 'quevedo' ); ?></button>
		<?php endif; ?>
		<hr class="wp-header-end">

		<?php if ( $trashed_id && 'trash' === get_post_status( $trashed_id ) && current_user_can( 'delete_post', $trashed_id ) ) : ?>
			<div class="notice notice-success"><p>
				<?php esc_html_e( 'Text moved to the Trash.', 'quevedo' ); ?>
				<a href="<?php echo esc_url( get_text_action_url( 'quevedo_restore', $trashed_id ) ); ?>"><?php esc_html_e( 'Undo', 'quevedo' ); ?></a>
			</p></div>
		<?php endif; ?>

		<?php if ( ! $texts ) : ?>
			<div class="quevedo-room__welcome">
				<?php print_welcome(); ?>
				<p><a class="button button-primary button-hero" href="<?php echo esc_url( get_writer_url() ); ?>"><?php esc_html_e( 'Start writing', 'quevedo' ); ?></a></p>
			</div>
		<?php else : ?>
			<p>
				<?php
				if ( can_move_to_editing() ) {
					esc_html_e( 'The texts you are still writing. When you finish one, move it to editing.', 'quevedo' );
				} else {
					esc_html_e( 'The texts you are still writing. When you finish one, mark it as ready for editing.', 'quevedo' );
				}
				?>
			</p>
			<ul class="quevedo-room__texts">
				<?php array_map( __NAMESPACE__ . '\print_text', $texts ); ?>
			</ul>
			<?php
			print_welcome_dialog();
			print_review_dialog();
			print_resume_dialog();
			print_locked_dialog( absint( filter_input( INPUT_GET, 'locked', FILTER_VALIDATE_INT ) ) );
			?>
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
	$other_writer = get_other_writer( $post->ID );
	$ready_date   = get_ready_date( $post->ID );
	$way_out      = can_move_to_editing() ? __( 'Move to editing', 'quevedo' ) : __( 'Ready for editing', 'quevedo' );

	$words   = preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\p{M}\'’-]*/u', get_plain_text( $post ) );
	$details = array(
		/* translators: %s: time since the last change, like "5 minutes". */
		sprintf( __( 'Changed %s ago', 'quevedo' ), human_time_diff( get_post_timestamp( $post, 'modified' ) ) ),
		/* translators: %s: number of words. */
		sprintf( _n( '%s word', '%s words', $words, 'quevedo' ), number_format_i18n( $words ) ),
	);
	if ( get_current_user_id() !== (int) $post->post_author ) {
		$details[] = get_the_author_meta( 'display_name', $post->post_author );
	}
	?>
	<li class="quevedo-room__text">
		<a class="quevedo-room__open" href="<?php echo esc_url( get_writer_url( $post->ID ) ); ?>"
			<?php
			if ( $ready_date && ! $other_writer ) {
				print_dialog_attributes( 'resume', $post );
			}
			?>
		>
			<strong><?php echo esc_html( get_text_name( $post ) ); ?></strong>
			<span><?php echo esc_html( implode( ' · ', array_filter( $details ) ) ); ?></span>
			<?php if ( $other_writer ) : ?>
				<span class="quevedo-room__locked">
					<?php
					/* translators: %s: name of the person who is writing in the text. */
					echo esc_html( sprintf( __( '%s is writing now', 'quevedo' ), $other_writer ) );
					?>
				</span>
			<?php endif; ?>
			<?php if ( $ready_date ) : ?>
				<span class="quevedo-room__ready">
					<?php
					/* translators: %s: time since the text was marked as ready, like "5 minutes". */
					echo esc_html( sprintf( __( 'Ready for editing (%s ago)', 'quevedo' ), human_time_diff( strtotime( $ready_date . ' UTC' ) ) ) );
					?>
				</span>
			<?php endif; ?>
		</a>
		<span class="quevedo-room__actions">
			<?php if ( $ready_date ) : ?>
				<a href="<?php echo esc_url( get_text_action_url( 'quevedo_resume', $post->ID ) ); ?>"><?php esc_html_e( 'Keep writing', 'quevedo' ); ?></a>
			<?php endif; ?>
			<?php if ( $other_writer ) : ?>
				<a href="<?php echo esc_url( get_locked_url( $post->ID ) ); ?>"><?php echo esc_html( $way_out ); ?></a>
			<?php elseif ( ! $ready_date || can_move_to_editing() ) : ?>
				<a href="<?php echo esc_url( get_review_url( $post->ID ) ); ?>" <?php print_dialog_attributes( 'review', $post ); ?>><?php echo esc_html( $way_out ); ?></a>
			<?php endif; ?>
			<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
				<a class="submitdelete" href="<?php echo esc_url( get_text_action_url( 'quevedo_trash', $post->ID ) ); ?>"><?php esc_html_e( 'Trash', 'quevedo' ); ?></a>
			<?php endif; ?>
		</span>
	</li>
	<?php
}

/**
 * Prints the dialog that confirms the way out: the move to the block editor or,
 * for people who cannot publish, the ready mark.
 *
 * @param \WP_Post|null $post Text to move. If empty, room.js fills it in.
 */
function print_review_dialog( $post = null ) {
	$way_out = get_way_out();
	?>
	<dialog id="quevedo-review" class="quevedo-dialog" aria-labelledby="quevedo-review-title">
		<h2 id="quevedo-review-title">
			<?php
			if ( can_move_to_editing() ) {
				esc_html_e( 'Move this text to editing?', 'quevedo' );
			} else {
				esc_html_e( 'Is this text ready for editing?', 'quevedo' );
			}
			?>
		</h2>
		<?php if ( ! $post ) : ?>
			<p><strong class="quevedo-dialog__name"></strong></p>
		<?php endif; ?>
		<?php if ( can_move_to_editing() ) : ?>
			<p><?php esc_html_e( 'You will edit it in WordPress, where you can add images, categories and design, and publish it. You will find it in Posts.', 'quevedo' ); ?></p>
			<p><?php esc_html_e( 'It does not come back to Quevedo.', 'quevedo' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Somebody else will edit it and publish it. Until they start, you can go back to writing it.', 'quevedo' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $way_out ); ?>">
			<input type="hidden" name="text" value="<?php echo esc_attr( $post ? $post->ID : '' ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $post ? wp_create_nonce( $way_out . '_' . $post->ID ) : '' ); ?>">
			<div class="quevedo-dialog__actions">
				<button type="submit" class="button" formmethod="dialog"><?php esc_html_e( 'Keep writing', 'quevedo' ); ?></button>
				<button type="submit" class="button button-primary" autofocus>
					<?php
					if ( can_move_to_editing() ) {
						esc_html_e( 'Move to editing', 'quevedo' );
					} else {
						esc_html_e( 'Ready for editing', 'quevedo' );
					}
					?>
				</button>
			</div>
		</form>
	</dialog>
	<?php
}

/**
 * Prints the dialog that says that somebody else is writing in a text.
 *
 * @param int $post_id Post ID.
 */
function print_locked_dialog( $post_id ) {
	if ( ! $post_id || ! is_in_writing( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$other_writer = get_other_writer( $post_id );
	if ( ! $other_writer ) {
		return;
	}
	?>
	<dialog id="quevedo-locked" class="quevedo-dialog" aria-labelledby="quevedo-locked-title">
		<h2 id="quevedo-locked-title">
			<?php
			/* translators: %s: name of the person who is writing in the text. */
			echo esc_html( sprintf( __( '%s is already writing in this text', 'quevedo' ), $other_writer ) );
			?>
		</h2>
		<p><strong><?php echo esc_html( get_text_name( get_post( $post_id ) ) ); ?></strong></p>
		<p><?php esc_html_e( 'If you take over, the other person will not be able to keep writing in it.', 'quevedo' ); ?></p>
		<form method="dialog" class="quevedo-dialog__actions">
			<button class="button button-primary" autofocus><?php esc_html_e( 'Cancel', 'quevedo' ); ?></button>
			<a class="button" href="<?php echo esc_url( get_take_over_url( $post_id ) ); ?>"><?php esc_html_e( 'Take over', 'quevedo' ); ?></a>
		</form>
	</dialog>
	<?php
}
