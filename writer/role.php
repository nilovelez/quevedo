<?php
/**
 * The writer role: people who only write. They can do the same as contributors,
 * but in the admin they only see Quevedo and their profile.
 *
 * It only hides screens. What they can do depends on their capabilities.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const WRITER_ROLE = 'quevedo_writer';

// Here, and not on activation, so that sites that update the plugin also get it.
// It stays when the plugin is deactivated, see uninstall.php.
if ( ! get_role( WRITER_ROLE ) ) {
	add_role(
		WRITER_ROLE,
		'Writer',
		array(
			'read'         => true,
			'edit_posts'   => true,
			'delete_posts' => true,
			// WordPress only lists as authors the users with a level above 0.
			'level_1'      => true,
			'level_0'      => true,
		)
	);
}

// Versions 2.1 and 2.2 created the role without levels. WordPress also keeps the
// level of each user, so it has to be updated too. This runs once: level_0 is
// added at the end, when everything else is done.
$quevedo_writer_role = get_role( WRITER_ROLE );
if ( $quevedo_writer_role && ! $quevedo_writer_role->has_cap( 'level_0' ) ) {
	$quevedo_writer_role->add_cap( 'level_1' );
	foreach ( get_users( array( 'role' => WRITER_ROLE ) ) as $quevedo_writer ) {
		$quevedo_writer->update_user_level_from_caps();
	}
	$quevedo_writer_role->add_cap( 'level_0' );
}

// WordPress keeps the name of the role in English and translates it when showing
// it, but it only knows the names of its own roles.
add_filter(
	'gettext_with_context_default',
	function ( $translation, $text, $context ) {
		if ( 'Writer' === $text && 'User role' === $context ) {
			return _x( 'Writer', 'User role', 'quevedo' );
		}
		return $translation;
	},
	10,
	3
);

/**
 * Whether the current user only sees Quevedo. Another role that can publish
 * needs the rest of the admin.
 */
function is_only_writer() {
	return in_array( WRITER_ROLE, wp_get_current_user()->roles, true ) && ! current_user_can( 'publish_posts' );
}

// Any other screen goes to the Writing Room, also after logging in. It has to be
// this early because WordPress checks the permissions of the screen right after.
add_action(
	'admin_menu',
	function () {
		global $pagenow;
		if ( ! is_only_writer() || 'profile.php' === $pagenow ) {
			return;
		}
		if ( 'admin.php' === $pagenow && in_array( filter_input( INPUT_GET, 'page' ), array( 'quevedo-writer', 'quevedo-guide' ), true ) ) {
			return;
		}
		wp_safe_redirect( get_room_url() );
		exit;
	},
	0
);

// Once all the plugins have added their menus.
add_action(
	'admin_menu',
	function () {
		global $menu;
		if ( ! is_only_writer() ) {
			return;
		}
		foreach ( $menu as $item ) {
			if ( ! in_array( $item[2], array( 'quevedo-writer', 'profile.php' ), true ) ) {
				remove_menu_page( $item[2] );
			}
		}
	},
	PHP_INT_MAX
);

// The links of the admin bar that go to other screens.
add_action(
	'admin_bar_menu',
	function ( $admin_bar ) {
		if ( ! is_only_writer() ) {
			return;
		}
		foreach ( array( 'wp-logo', 'dashboard', 'command-palette', 'comments', 'new-content', 'edit' ) as $node_id ) {
			$admin_bar->remove_node( $node_id );
		}
	},
	PHP_INT_MAX
);

// The command palette also goes to other screens.
add_action(
	'admin_enqueue_scripts',
	function () {
		if ( is_only_writer() ) {
			remove_action( 'admin_enqueue_scripts', 'wp_enqueue_command_palette_assets' );
		}
	},
	0
);
