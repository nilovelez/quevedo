<?php
/**
 * The writing editor.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require __DIR__ . '/stage.php';
require __DIR__ . '/room.php';
require __DIR__ . '/lock.php';
require __DIR__ . '/ready.php';
require __DIR__ . '/version.php';
require __DIR__ . '/welcome.php';
require __DIR__ . '/editor-settings.php';
require __DIR__ . '/role.php';
require __DIR__ . '/guide.php';

add_action(
	'admin_menu',
	function () {
		$menu_title  = __( 'Writing', 'quevedo' );
		$ready_count = can_move_to_editing() ? count_texts( 'ready' ) : 0;
		if ( $ready_count ) {
			/* translators: %s: number of texts. */
			$ready_text  = sprintf( _n( '%s item ready for editing', '%s items ready for editing', $ready_count, 'quevedo' ), number_format_i18n( $ready_count ) );
			$menu_title .= sprintf(
				' <span class="awaiting-mod"><span class="pending-count" aria-hidden="true">%s</span><span class="screen-reader-text">%s</span></span>',
				esc_html( number_format_i18n( $ready_count ) ),
				esc_html( $ready_text )
			);
		}
		add_menu_page(
			__( 'Writing', 'quevedo' ),
			$menu_title,
			'edit_posts',
			'quevedo-writer',
			__NAMESPACE__ . '\writer_page_callback',
			// The icon comes from quill.css.
			'none',
			4
		);
		add_submenu_page(
			'quevedo-writer',
			__( 'Writing Room', 'quevedo' ),
			__( 'Writing Room', 'quevedo' ),
			'edit_posts',
			'quevedo-writer',
			__NAMESPACE__ . '\writer_page_callback'
		);
		// A link to the first page, which opens the editor.
		add_submenu_page(
			'quevedo-writer',
			__( 'Write', 'quevedo' ),
			__( 'Write', 'quevedo' ),
			'edit_posts',
			'admin.php?page=quevedo-writer&post=new'
		);
		$guide_hook = add_submenu_page(
			'quevedo-writer',
			__( 'Guide', 'quevedo' ),
			__( 'Guide', 'quevedo' ),
			'edit_posts',
			'quevedo-guide',
			__NAMESPACE__ . '\print_guide'
		);
		add_action( 'admin_print_styles-' . $guide_hook, __NAMESPACE__ . '\enqueue_guide_styles' );
	}
);

add_action(
	'admin_bar_menu',
	function ( $admin_bar ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$admin_bar->add_node(
			array(
				'id'    => 'quevedo-writer',
				'title' => '<span class="ab-icon quevedo-quill" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Write', 'quevedo' ) . '</span>',
				'href'  => get_writer_url(),
			)
		);
		// Only visible on small screens, instead of the other one.
		$admin_bar->add_node(
			array(
				'id'    => 'quevedo-room',
				'title' => '<span class="ab-icon quevedo-quill" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Writing', 'quevedo' ) . '</span>',
				'href'  => get_room_url(),
			)
		);
	},
	75
);

/**
 * Loads the icon of the menu and the admin bar.
 */
function enqueue_quill() {
	if ( is_admin() || ( is_admin_bar_showing() && current_user_can( 'edit_posts' ) ) ) {
		wp_enqueue_style( 'quevedo-quill', plugin_dir_url( __FILE__ ) . 'quill.css', array(), filemtime( __DIR__ . '/quill.css' ) );
	}
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_quill' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_quill' );

/**
 * Whether the current screen is the editor, and not the list of texts.
 */
function is_writer_editor() {
	return null !== filter_input( INPUT_GET, 'post' );
}

/**
 * Returns the post to write: the one in the URL, or a new empty one.
 *
 * @return \WP_Post
 */
function get_writer_post() {
	$post_id = absint( filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT ) );
	if ( ! $post_id ) {
		return get_default_post_to_edit( 'post', true );
	}

	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You can’t edit this text.', 'quevedo' ) );
	}
	if ( 'auto-draft' !== $post->post_status && ! is_in_writing( $post_id ) ) {
		wp_die( esc_html__( 'This text is no longer in the Writing Room.', 'quevedo' ) );
	}
	return $post;
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		if ( 'toplevel_page_quevedo-writer' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'quevedo-dialogs', plugin_dir_url( __FILE__ ) . 'dialogs.css', array(), filemtime( __DIR__ . '/dialogs.css' ) );
		if ( ! is_writer_editor() ) {
			wp_enqueue_style(
				'quevedo-room',
				plugin_dir_url( __FILE__ ) . 'room.css',
				array(),
				filemtime( __DIR__ . '/room.css' )
			);
			wp_enqueue_script( 'quevedo-room', plugin_dir_url( __FILE__ ) . 'room.js', array(), filemtime( __DIR__ . '/room.js' ), true );
			return;
		}

		$post = get_writer_post();
		add_action( 'admin_footer', fn() => print_review_dialog( $post ) );
		// The color theme from the first moment, before the editor loads.
		add_filter( 'admin_body_class', fn( $classes ) => $classes . ' quevedo-is-' . get_editor_settings()['theme'] );

		wp_enqueue_style(
			'quevedo-writer',
			plugin_dir_url( __FILE__ ) . 'writer.css',
			array( 'wp-components', 'wp-block-editor', 'wp-format-library' ),
			filemtime( __DIR__ . '/writer.css' )
		);
		wp_enqueue_script( 'quevedo-paste', plugin_dir_url( __FILE__ ) . 'paste.js', array(), filemtime( __DIR__ . '/paste.js' ), true );
		wp_enqueue_script(
			'quevedo-writer',
			plugin_dir_url( __FILE__ ) . 'writer.js',
			array(
				'heartbeat',
				'quevedo-paste',
				'wp-api-fetch',
				'wp-block-editor',
				'wp-block-library',
				'wp-blocks',
				'wp-components',
				'wp-core-data',
				'wp-data',
				'wp-element',
				'wp-format-library',
				'wp-hooks',
				'wp-i18n',
				'wp-rich-text',
			),
			filemtime( __DIR__ . '/writer.js' ),
			true
		);
		wp_set_script_translations( 'quevedo-writer', 'quevedo' );
		wp_localize_script(
			'quevedo-writer',
			'quevedoWriter',
			array(
				'postId'    => (string) $post->ID,
				'isNew'     => 'auto-draft' === $post->post_status ? '1' : '',
				'writerUrl' => get_writer_url( $post->ID ),
				'exitUrl'   => get_room_url(),
				'status'    => WRITING_STATUS,
				'lock'      => implode( ':', wp_set_post_lock( $post->ID ) ),
				'lockNonce' => wp_create_nonce( 'update-post_' . $post->ID ),
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'settings'  => get_editor_settings(),
				'canMove'   => can_move_to_editing() ? '1' : '',
				// Styles and scripts that the editor canvas loads inside its iframe.
				'assets'    => get_canvas_assets(),
			)
		);
	}
);

/**
 * Returns the styles and scripts of the canvas, without the notice of the expired
 * session: WordPress prints it with them, and it was visible while loading. The
 * one of the page, outside the canvas, still works.
 *
 * @return array
 */
function get_canvas_assets() {
	$priority = has_action( 'wp_print_footer_scripts', 'wp_auth_check_html' );
	if ( false === $priority ) {
		return _wp_get_iframed_editor_assets();
	}
	remove_action( 'wp_print_footer_scripts', 'wp_auth_check_html', $priority );
	$assets = _wp_get_iframed_editor_assets();
	add_action( 'wp_print_footer_scripts', 'wp_auth_check_html', $priority );
	return $assets;
}

// Ask the browser to shrink the page when the on-screen keyboard opens, instead
// of covering it. Supported by Chrome on Android; writer.js covers the rest.
add_filter(
	'admin_viewport_meta',
	function ( $viewport_meta ) {
		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_quevedo-writer' === $screen->id && is_writer_editor() ) {
			$viewport_meta .= ',interactive-widget=resizes-content';
		}
		return $viewport_meta;
	}
);

/**
 * Prints the shape of the editor, visible until it has loaded. See writer.js.
 */
function print_skeleton() {
	$post     = get_post( absint( filter_input( INPUT_GET, 'post', FILTER_VALIDATE_INT ) ) );
	$has_text = $post && '' !== trim( $post->post_content );
	?>
	<div id="quevedo-skeleton" aria-hidden="true">
		<div class="quevedo-skeleton__bar">
			<span class="quevedo-skeleton__start"></span>
			<span class="quevedo-skeleton__tools"></span>
			<span class="quevedo-skeleton__end"></span>
		</div>
		<div class="quevedo-skeleton__page">
			<span class="quevedo-skeleton__title"></span>
			<?php if ( $has_text ) : ?>
				<span></span><span></span><span></span>
				<span></span><span></span><span></span>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Prints the editor or the list of texts.
 */
function writer_page_callback() {
	if ( is_writer_editor() ) {
		printf( '<div id="quevedo-writer" data-environment="%s"></div>', esc_attr( get_editor_settings()['theme'] ) );
		print_skeleton();
	} else {
		print_room();
	}
}
