<?php
/**
 * The writing room: the list of texts being written, and the dialogs to move one
 * of them to the block editor or to take it over.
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
 *
 * @param string $view Texts to show: "all", "mine", "ready" or "trash".
 */
function get_room_url( $view = 'all' ) {
	$url = admin_url( 'admin.php?page=quevedo-writer' );
	return 'all' === $view ? $url : add_query_arg( 'view', $view, $url );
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
 * Looks for the texts that the current user can edit, the last changed first.
 *
 * @param string $view Texts to look for: "all", "mine", "ready" or "trash".
 * @param array  $args More arguments for the query.
 * @return \WP_Query
 */
function query_texts( $view = 'all', $args = array() ) {
	$defaults = array(
		'post_type'           => 'post',
		'post_status'         => WRITING_STATUS,
		// The ID keeps the order fixed between pages when two dates are the same.
		'orderby'             => array(
			'modified' => 'DESC',
			'ID'       => 'DESC',
		),
		'ignore_sticky_posts' => true,
	);
	if ( 'ready' === $view ) {
		// Those that have waited longest go first.
		$defaults['meta_key'] = READY_META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few texts have it.
		$defaults['orderby']  = array(
			'meta_value' => 'ASC', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Only sorts.
			'ID'         => 'ASC',
		);
	} elseif ( 'trash' === $view ) {
		// WordPress keeps the status that each post had. Only those from the writing stage.
		$defaults['post_status'] = 'trash';
		$defaults['meta_key']    = '_wp_trash_meta_status'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only posts in the trash have it.
		$defaults['meta_value']  = WRITING_STATUS; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- The same.
	}
	if ( 'mine' === $view || ! current_user_can( 'edit_others_posts' ) ) {
		$defaults['author'] = get_current_user_id();
	}
	return new \WP_Query( array_merge( $defaults, $args ) );
}

/**
 * Returns how many texts there are.
 *
 * @param string $view Texts to count: "all", "mine", "ready" or "trash".
 */
function count_texts( $view = 'all' ) {
	$query = query_texts(
		$view,
		array(
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $query->found_posts;
}

/**
 * Returns the words searched in the list.
 */
function get_searched_text() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only filters the list.
	return isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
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
	return '' !== $first_words ? $first_words : __( '(untitled)', 'quevedo' );
}

// The list of posts does not show these texts, but says where they are.
add_filter(
	'views_edit-post',
	function ( $views ) {
		$count = count_texts();
		if ( ! $count ) {
			return $views;
		}
		$link = sprintf(
			'<a href="%s">%s <span class="count">(%s)</span></a>',
			esc_url( get_room_url() ),
			esc_html__( 'In progress', 'quevedo' ),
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
 * Returns the attributes, escaped, of a link that opens a dialog about a text, see room.js.
 *
 * @param string   $dialog Dialog: "review" or "resume".
 * @param \WP_Post $post   Post.
 */
function get_dialog_attributes( $dialog, $post ) {
	$action = 'review' === $dialog ? get_way_out() : 'quevedo_resume';
	return sprintf(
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

// The actions for several texts at once, also used by "Undo".
add_action(
	'load-toplevel_page_quevedo-writer',
	function () {
		if ( is_writer_editor() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked below, before doing anything.
		$action = '';
		foreach ( array( 'action2', 'action' ) as $field ) {
			if ( isset( $_GET[ $field ] ) && in_array( $_GET[ $field ], array( 'trash', 'restore', 'delete' ), true ) ) {
				$action = sanitize_key( $_GET[ $field ] );
			}
		}
		$post_ids = isset( $_GET['texts'] ) ? array_filter( array_map( 'absint', (array) $_GET['texts'] ) ) : array();
		// phpcs:enable

		if ( $action && $post_ids ) {
			check_admin_referer( 'bulk-quevedo-texts' );
			$done = array_filter( $post_ids, fn( $post_id ) => apply_text_action( $action, $post_id ) );
			$url  = get_room_url( 'delete' === $action ? 'trash' : 'all' );
			if ( $done ) {
				$results = array(
					'trash'   => array( 'trashed' => implode( ',', $done ) ),
					'restore' => array( 'untrashed' => count( $done ) ),
					'delete'  => array( 'deleted' => count( $done ) ),
				);
				$url     = add_query_arg( $results[ $action ], $url );
			}
			wp_safe_redirect( $url );
			exit;
		}

		// The filters and the search send the whole form. Leave the address clean.
		if ( null !== filter_input( INPUT_GET, '_wp_http_referer' ) && isset( $_SERVER['REQUEST_URI'] ) ) {
			wp_safe_redirect( remove_query_arg( array( '_wp_http_referer', '_wpnonce', 'action', 'action2', 'texts' ), esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) );
			exit;
		}
	}
);

/**
 * Prints the result of the last action.
 */
function print_room_notice() {
	$message = '';
	$undo    = '';
	$trashed = filter_input( INPUT_GET, 'trashed' );
	if ( $trashed ) {
		$post_ids = array_filter( array_map( 'absint', explode( ',', $trashed ) ), __NAMESPACE__ . '\is_trashed_text' );
		if ( $post_ids ) {
			/* translators: %s: number of texts. */
			$message = sprintf( _n( '%s item moved to the Trash.', '%s items moved to the Trash.', count( $post_ids ), 'quevedo' ), number_format_i18n( count( $post_ids ) ) );
			$undo    = add_query_arg(
				array(
					'action' => 'restore',
					'texts'  => $post_ids,
				),
				get_room_url()
			);
		}
	}
	$untrashed = absint( filter_input( INPUT_GET, 'untrashed', FILTER_VALIDATE_INT ) );
	if ( $untrashed ) {
		/* translators: %s: number of texts. */
		$message = sprintf( _n( '%s item restored from the Trash.', '%s items restored from the Trash.', $untrashed, 'quevedo' ), number_format_i18n( $untrashed ) );
	}
	$deleted = absint( filter_input( INPUT_GET, 'deleted', FILTER_VALIDATE_INT ) );
	if ( $deleted ) {
		/* translators: %s: number of texts. */
		$message = sprintf( _n( '%s item permanently deleted.', '%s items permanently deleted.', $deleted, 'quevedo' ), number_format_i18n( $deleted ) );
	}
	if ( ! $message ) {
		return;
	}
	?>
	<div class="notice notice-success is-dismissible"><p>
		<?php echo esc_html( $message ); ?>
		<?php if ( $undo ) : ?>
			<a href="<?php echo esc_url( wp_nonce_url( $undo, 'bulk-quevedo-texts' ) ); ?>"><?php esc_html_e( 'Undo', 'quevedo' ); ?></a>
		<?php endif; ?>
	</p></div>
	<?php
}

/**
 * Prints a hidden link that room.js follows to open a dialog, when another
 * screen asks for it. The text may not be in the current page of the table.
 */
function print_asked_dialog() {
	$review_id = absint( filter_input( INPUT_GET, 'review', FILTER_VALIDATE_INT ) );
	$post_id   = $review_id ? $review_id : absint( filter_input( INPUT_GET, 'resume', FILTER_VALIDATE_INT ) );
	if ( ! $post_id || ! is_in_writing( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$dialog = $review_id ? 'review' : 'resume';
	// Whoever cannot move a text that is ready can only go on writing it.
	if ( ! can_move_to_editing() && '' !== get_ready_date( $post_id ) ) {
		$dialog = 'resume';
	}
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
	echo '<a hidden class="quevedo-room__asked"' . get_dialog_attributes( $dialog, get_post( $post_id ) ) . '></a>';
}

/**
 * Prints the list of texts being written.
 */
function print_room() {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	require_once __DIR__ . '/class-texts-table.php';

	// The links of the table repeat the current address: these are only for once.
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$_SERVER['REQUEST_URI'] = remove_query_arg( array( 'review', 'resume', 'locked', 'trashed', 'untrashed', 'deleted' ), esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
	}

	$view     = (string) filter_input( INPUT_GET, 'view' );
	$view     = in_array( $view, array( 'mine', 'ready', 'trash' ), true ) ? $view : 'all';
	$search   = get_searched_text();
	$is_empty = 'all' === $view && '' === $search && ! count_texts();
	$table    = new Texts_Table( $view );
	?>
	<div class="wrap quevedo-room">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Writing Room', 'quevedo' ); ?></h1>
		<a href="<?php echo esc_url( get_writer_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Write', 'quevedo' ); ?></a>
		<?php if ( ! $is_empty ) : ?>
			<a class="quevedo-room__help" href="<?php echo esc_url( admin_url( 'admin.php?page=quevedo-guide' ) ); ?>"><?php esc_html_e( 'How it works', 'quevedo' ); ?></a>
		<?php endif; ?>
		<?php if ( '' !== $search ) : ?>
			<span class="subtitle">
				<?php
				/* translators: %s: words searched. */
				echo esc_html( sprintf( __( 'Search results for: %s', 'quevedo' ), $search ) );
				?>
			</span>
		<?php endif; ?>
		<hr class="wp-header-end">

		<?php
		print_room_notice();
		if ( ! $is_empty || count_texts( 'trash' ) ) {
			$table->views();
		}
		?>

		<?php if ( $is_empty ) : ?>
			<div class="quevedo-room__welcome">
				<?php print_welcome(); ?>
				<p>
					<a class="button button-primary button-hero" href="<?php echo esc_url( get_writer_url() ); ?>"><?php esc_html_e( 'Start writing', 'quevedo' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=quevedo-guide' ) ); ?>"><?php esc_html_e( 'Read the guide', 'quevedo' ); ?></a>
				</p>
			</div>
		<?php else : ?>
			<form method="get">
				<input type="hidden" name="page" value="quevedo-writer">
				<?php if ( 'all' !== $view ) : ?>
					<input type="hidden" name="view" value="<?php echo esc_attr( $view ); ?>">
				<?php endif; ?>
				<?php
				$table->prepare_items();
				$table->search_box( __( 'Search', 'quevedo' ), 'quevedo-text' );
				$table->display();
				?>
			</form>
			<?php
			print_review_dialog();
			print_resume_dialog();
			print_asked_dialog();
			print_locked_dialog( absint( filter_input( INPUT_GET, 'locked', FILTER_VALIDATE_INT ) ) );
			?>
		<?php endif; ?>
	</div>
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
				esc_html_e( 'Ready to move on to editing?', 'quevedo' );
			} else {
				esc_html_e( 'Is this text ready for editing?', 'quevedo' );
			}
			?>
		</h2>
		<?php if ( ! $post ) : ?>
			<p><strong class="quevedo-dialog__name"></strong></p>
		<?php endif; ?>
		<?php if ( can_move_to_editing() ) : ?>
			<p><?php esc_html_e( 'You’ll edit and publish it in the block editor, where you can add images, categories, and design. You’ll find it in Posts.', 'quevedo' ); ?></p>
			<p><?php esc_html_e( 'You won’t be able to open it in Quevedo again.', 'quevedo' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Someone else will edit and publish it. You can keep writing until they start.', 'quevedo' ); ?></p>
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
			echo esc_html( sprintf( __( '%s is already working on this text', 'quevedo' ), $other_writer ) );
			?>
		</h2>
		<p><strong><?php echo esc_html( get_text_name( get_post( $post_id ) ) ); ?></strong></p>
		<p><?php esc_html_e( 'If you take over, they won’t be able to keep writing.', 'quevedo' ); ?></p>
		<form method="dialog" class="quevedo-dialog__actions">
			<button class="button button-primary" autofocus><?php esc_html_e( 'Cancel', 'quevedo' ); ?></button>
			<a class="button" href="<?php echo esc_url( get_take_over_url( $post_id ) ); ?>"><?php esc_html_e( 'Take over', 'quevedo' ); ?></a>
		</form>
	</dialog>
	<?php
}
