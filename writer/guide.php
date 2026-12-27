<?php
/**
 * The guide: how to write with Quevedo, for the people who write.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the styles of the guide.
 */
function enqueue_guide_styles() {
	// The styles of the three steps are there too.
	wp_enqueue_style( 'quevedo-dialogs', plugin_dir_url( __FILE__ ) . 'dialogs.css', array(), filemtime( __DIR__ . '/dialogs.css' ) );
	wp_enqueue_style( 'quevedo-guide', plugin_dir_url( __FILE__ ) . 'guide.css', array(), filemtime( __DIR__ . '/guide.css' ) );
}

/**
 * Prints a table of shortcuts.
 *
 * @param string   $keys_title Title of the column of shortcuts.
 * @param string[] $shortcuts  What each shortcut does, by shortcut. Two spaces separate the options.
 */
function print_shortcuts( $keys_title, $shortcuts ) {
	?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php echo esc_html( $keys_title ); ?></th>
				<th scope="col"><?php esc_html_e( 'What you get', 'quevedo' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $shortcuts as $keys => $result ) : ?>
				<tr>
					<td>
						<?php foreach ( explode( '  ', $keys ) as $option ) : ?>
							<code><?php echo esc_html( $option ); ?></code>
						<?php endforeach; ?>
					</td>
					<td><?php echo esc_html( $result ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Prints the guide.
 */
function print_guide() {
	?>
	<div class="wrap quevedo-guide">
		<h1><?php esc_html_e( 'Guide', 'quevedo' ); ?></h1>

		<div class="quevedo-guide__welcome"><?php print_welcome(); ?></div>

		<h2><?php esc_html_e( 'Writing', 'quevedo' ); ?></h2>
		<ul>
			<li><?php esc_html_e( 'Click “Write”, in the menu or at the top of the screen, and start typing. The title can wait.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'Your work is saved as you type. You’ll see “Saved” at the bottom when everything is safe.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'The toolbar has headings, lists, quotes, code, bold, italics, and links. Headings start at level 2, because the title is level 1.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'There are three color themes: light, sepia, and dark. Quevedo remembers the one you choose.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'Images come later, in the block editor.', 'quevedo' ); ?></li>
		</ul>

		<h2><?php esc_html_e( 'Markdown shortcuts', 'quevedo' ); ?></h2>
		<p><?php esc_html_e( 'You can format your text without leaving the keyboard. At the start of a line, type one of these and then a space:', 'quevedo' ); ?></p>
		<?php
		print_shortcuts(
			__( 'At the start of a line', 'quevedo' ),
			array(
				'##'     => __( 'Heading 2. Add more # signs for smaller headings, up to six', 'quevedo' ),
				'-  *'   => __( 'Bulleted list', 'quevedo' ),
				'1.  1)' => __( 'Numbered list', 'quevedo' ),
				'>'      => __( 'Quote', 'quevedo' ),
				'```'    => __( 'Code', 'quevedo' ),
			)
		);
		?>
		<p><?php esc_html_e( 'And these work anywhere, as soon as you type the last asterisk:', 'quevedo' ); ?></p>
		<?php
		print_shortcuts(
			__( 'Around your words', 'quevedo' ),
			array(
				'**' . __( 'words', 'quevedo' ) . '**'   => __( 'Bold', 'quevedo' ),
				'*' . __( 'words', 'quevedo' ) . '*'     => __( 'Italic', 'quevedo' ),
				'***' . __( 'words', 'quevedo' ) . '***' => __( 'Bold and italic', 'quevedo' ),
			)
		);
		?>
		<p><?php esc_html_e( 'Not what you wanted? Press Ctrl + Z to get back what you typed.', 'quevedo' ); ?></p>

		<h2><?php esc_html_e( 'Keyboard shortcuts', 'quevedo' ); ?></h2>
		<p><?php esc_html_e( 'On a Mac, use ⌘ instead of Ctrl.', 'quevedo' ); ?></p>
		<?php
		print_shortcuts(
			__( 'Keys', 'quevedo' ),
			array(
				'Ctrl + B'         => __( 'Bold', 'quevedo' ),
				'Ctrl + I'         => __( 'Italic', 'quevedo' ),
				'Ctrl + K'         => __( 'Link, with some words selected', 'quevedo' ),
				'Ctrl + Z'         => __( 'Undo', 'quevedo' ),
				'Ctrl + Shift + Z' => __( 'Redo', 'quevedo' ),
				'Ctrl + S'         => __( 'Save now, without waiting', 'quevedo' ),
				'Enter, Enter'     => __( 'Leave a list or a quote', 'quevedo' ),
				'Shift + Enter'    => __( 'New line in the same paragraph', 'quevedo' ),
			)
		);
		?>

		<h2><?php esc_html_e( 'Pasting', 'quevedo' ); ?></h2>
		<ul>
			<li><?php esc_html_e( 'When you paste from another program, headings, lists, links, bold, and italics are kept. Colors, sizes, and images are left out.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'Pasted Markdown is converted too.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'To add a link, select some words and paste the address over them.', 'quevedo' ); ?></li>
		</ul>

		<h2><?php esc_html_e( 'The Writing Room', 'quevedo' ); ?></h2>
		<ul>
			<li><?php esc_html_e( 'It keeps everything you’re working on, separate from your posts. What you changed last comes first.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'If you delete something by mistake, look in “Trash”, above the list.', 'quevedo' ); ?></li>
		</ul>

		<h2><?php esc_html_e( 'When you finish', 'quevedo' ); ?></h2>
		<ul>
			<li><?php esc_html_e( 'If you can publish, click “Move to editing”. Your text becomes a draft and opens in the block editor.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'If you can’t publish, click “Ready for editing”. Your text stays in the Writing Room until someone else takes it from there. If you need to change something before that, click “Keep writing”.', 'quevedo' ); ?></li>
		</ul>

		<h2><?php esc_html_e( 'Writing with other people', 'quevedo' ); ?></h2>
		<ul>
			<li><?php esc_html_e( 'Only one person can write in a text at a time. If someone else has it open, you’ll see who it is, and you can wait or take over.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'If you change the same text on two devices, Quevedo asks you which version to keep. The other one is saved as a revision.', 'quevedo' ); ?></li>
			<li><?php esc_html_e( 'The Writer role is for people who only write. They see the Writing Room, this guide, and their profile, and can’t publish. An administrator can choose it in Users.', 'quevedo' ); ?></li>
		</ul>
	</div>
	<?php
}
