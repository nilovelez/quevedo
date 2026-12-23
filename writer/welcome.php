<?php
/**
 * The welcome: a small window that explains how writing with Quevedo works. Each
 * person sees it once, the first time they enter the writing room. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const WELCOME_META = 'quevedo_welcome_seen';

// After activating the plugin, go to the writing room. See the activation hook in quevedo.php.
add_action(
	'admin_init',
	function () {
		$user_id = get_current_user_id();
		if ( wp_doing_ajax() || (int) get_transient( 'quevedo_activated' ) !== $user_id ) {
			return;
		}
		delete_transient( 'quevedo_activated' );

		// Not while activating several plugins at once, or if the person already knows it.
		$is_bulk = null !== filter_input( INPUT_GET, 'activate-multi' );
		if ( $is_bulk || is_network_admin() || ! current_user_can( 'edit_posts' ) || get_user_meta( $user_id, WELCOME_META, true ) ) {
			return;
		}
		wp_safe_redirect( get_room_url() );
		exit;
	}
);

/**
 * Prints the three steps of a text.
 */
function print_steps() {
	$steps = array(
		'write'   => array(
			__( 'Write', 'quevedo' ),
			__( 'In Quevedo. Just you and your text. It saves itself.', 'quevedo' ),
		),
		'edit'    => array(
			__( 'Edit', 'quevedo' ),
			__( 'In WordPress. Add images, categories and design to the post.', 'quevedo' ),
		),
		'publish' => array(
			__( 'Publish', 'quevedo' ),
			__( 'Whenever you want. Quevedo never publishes for you.', 'quevedo' ),
		),
	);
	?>
	<ol class="quevedo-steps">
		<?php foreach ( $steps as $slug => $step ) : ?>
			<li class="quevedo-steps__step is-<?php echo esc_attr( $slug ); ?>">
				<strong><?php echo esc_html( $step[0] ); ?></strong>
				<span><?php echo esc_html( $step[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
}

/**
 * Prints the welcome dialog.
 *
 * @param bool $can_open Whether it can open by itself, if this person has not seen it.
 */
function print_welcome_dialog( $can_open ) {
	$user_id = get_current_user_id();
	$is_open = $can_open && ! get_user_meta( $user_id, WELCOME_META, true );
	if ( $is_open ) {
		update_user_meta( $user_id, WELCOME_META, 1 );
	}
	?>
	<dialog id="quevedo-welcome" class="quevedo-dialog is-wide" aria-labelledby="quevedo-welcome-title" <?php echo $is_open ? 'data-open' : ''; ?>>
		<h2 id="quevedo-welcome-title"><?php esc_html_e( 'Write first, edit later', 'quevedo' ); ?></h2>
		<?php print_steps(); ?>
		<p><?php esc_html_e( 'Once a text moves to editing, you will find it in Posts, and it does not come back to Quevedo.', 'quevedo' ); ?></p>
		<form method="dialog" class="quevedo-dialog__actions">
			<button class="button"><?php esc_html_e( 'See the Writing Room', 'quevedo' ); ?></button>
			<a class="button button-primary" href="<?php echo esc_url( get_writer_url() ); ?>" autofocus><?php esc_html_e( 'Start writing', 'quevedo' ); ?></a>
		</form>
	</dialog>
	<?php
}
