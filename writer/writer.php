<?php
/**
 * Prototype of the writing editor. Experimental, not for release.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'Write', 'quevedo' ),
			__( 'Write', 'quevedo' ),
			'edit_posts',
			'quevedo-writer',
			__NAMESPACE__ . '\writer_page_callback',
			'dashicons-edit-large',
			4
		);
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
				'title' => __( 'Write', 'quevedo' ),
				'href'  => admin_url( 'admin.php?page=quevedo-writer' ),
			)
		);
	},
	75
);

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
		wp_die( esc_html__( 'You cannot edit this text.', 'quevedo' ) );
	}
	if ( ! in_array( $post->post_status, array( 'auto-draft', 'draft' ), true ) ) {
		wp_die( esc_html__( 'Only drafts can be opened in Quevedo.', 'quevedo' ) );
	}
	return $post;
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		if ( 'toplevel_page_quevedo-writer' !== $hook_suffix ) {
			return;
		}

		$post = get_writer_post();

		wp_enqueue_style(
			'quevedo-writer',
			plugin_dir_url( __FILE__ ) . 'writer.css',
			array( 'wp-components', 'wp-block-editor', 'wp-format-library' ),
			filemtime( __DIR__ . '/writer.css' )
		);
		wp_enqueue_script(
			'quevedo-writer',
			plugin_dir_url( __FILE__ ) . 'writer.js',
			array(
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
		wp_localize_script(
			'quevedo-writer',
			'quevedoWriter',
			array(
				'postId'    => (string) $post->ID,
				'isNew'     => 'auto-draft' === $post->post_status ? '1' : '',
				'writerUrl' => admin_url( 'admin.php?page=quevedo-writer&post=' . $post->ID ),
				'reviewUrl' => admin_url( 'post.php?action=edit&post=' . $post->ID ),
				'exitUrl'   => admin_url(),
				// Styles and scripts that the editor canvas loads inside its iframe.
				'assets'    => _wp_get_iframed_editor_assets(),
			)
		);
	}
);

// Ask the browser to shrink the page when the on-screen keyboard opens, instead
// of covering it. Supported by Chrome on Android; writer.js covers the rest.
add_filter(
	'admin_viewport_meta',
	function ( $viewport_meta ) {
		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_quevedo-writer' === $screen->id ) {
			$viewport_meta .= ',interactive-widget=resizes-content';
		}
		return $viewport_meta;
	}
);

// WordPress refuses to save a post without title and content. In the writer,
// deleting everything has to be saved too, or the old text would come back.
add_filter(
	'wp_insert_post_empty_content',
	function ( $maybe_empty, $postarr ) {
		if ( ! $maybe_empty || ! isset( $_SERVER['HTTP_X_QUEVEDO_WRITER'] ) || empty( $postarr['ID'] ) ) {
			return $maybe_empty;
		}
		return ! ( 'post' === get_post_type( $postarr['ID'] ) && 'draft' === get_post_status( $postarr['ID'] ) );
	},
	10,
	2
);

/**
 * Prints the container of the writing editor.
 */
function writer_page_callback() {
	echo '<div id="quevedo-writer"></div>';
}
