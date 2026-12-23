<?php
/**
 * The welcome: explains how writing with Quevedo works. It fills the writing room
 * while it is empty, and activating the plugin goes there. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// After activating the plugin, go to the writing room. See the activation hook in quevedo.php.
add_action(
	'admin_init',
	function () {
		$user_id = get_current_user_id();
		if ( wp_doing_ajax() || (int) get_transient( 'quevedo_activated' ) !== $user_id ) {
			return;
		}
		delete_transient( 'quevedo_activated' );

		// Not while activating several plugins at once.
		$is_bulk = null !== filter_input( INPUT_GET, 'activate-multi' );
		if ( $is_bulk || is_network_admin() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_safe_redirect( get_room_url() );
		exit;
	}
);

/**
 * Prints the explanation: the three steps of a text. It does not say who edits
 * and publishes, because it may not be the person who writes.
 */
function print_welcome() {
	$steps = array(
		'write'   => array(
			__( 'Write', 'quevedo' ),
			__( 'You write the text in Quevedo, without distractions. It saves itself.', 'quevedo' ),
		),
		'edit'    => array(
			__( 'Edit', 'quevedo' ),
			__( 'The post is edited in WordPress, with its images, categories and design.', 'quevedo' ),
		),
		'publish' => array(
			__( 'Publish', 'quevedo' ),
			__( 'The post is published from WordPress. Quevedo never publishes anything.', 'quevedo' ),
		),
	);
	?>
	<h2 id="quevedo-welcome-title" class="quevedo-steps__title"><?php esc_html_e( 'Write first, edit later', 'quevedo' ); ?></h2>
	<ol class="quevedo-steps">
		<?php foreach ( $steps as $slug => $step ) : ?>
			<li class="quevedo-steps__step">
				<img src="<?php echo esc_url( plugins_url( 'img/' . $slug . '.png', __DIR__ ) ); ?>" alt="" width="128" height="128">
				<strong><?php echo esc_html( $step[0] ); ?></strong>
				<span><?php echo esc_html( $step[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
	<p class="quevedo-steps__note"><?php esc_html_e( 'Once a text moves to editing, you will find it in Posts, and it does not come back to Quevedo.', 'quevedo' ); ?></p>
	<?php
}

/**
 * Prints the same explanation in a dialog, for when the room has texts.
 */
function print_welcome_dialog() {
	?>
	<dialog id="quevedo-welcome" class="quevedo-dialog is-wide" aria-labelledby="quevedo-welcome-title">
		<?php print_welcome(); ?>
		<form method="dialog" class="quevedo-dialog__actions">
			<button class="button button-primary"><?php esc_html_e( 'Close', 'quevedo' ); ?></button>
		</form>
	</dialog>
	<?php
}
