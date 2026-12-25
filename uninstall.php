<?php
/**
 * Uninstall script
 *
 * This file contains all the logic required to uninstall the plugin
 *
 * @package WordPress
 * @subpackage Quevedo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'quevedo_features' );
delete_option( 'quevedo_thumbnail' );
delete_option( 'quevedo_thumbnail_features' );
delete_metadata( 'user', 0, 'quevedo_editor_settings', '', true );

/**
 * Removes the writer role from the current site. Its users become contributors,
 * who can do the same.
 */
function quevedo_remove_writer_role() {
	foreach ( get_users( array( 'role' => 'quevedo_writer' ) ) as $user ) {
		$user->remove_role( 'quevedo_writer' );
		$user->add_role( 'contributor' );
	}
	if ( 'quevedo_writer' === get_option( 'default_role' ) ) {
		update_option( 'default_role', 'contributor' );
	}
	remove_role( 'quevedo_writer' );
}

if ( is_multisite() ) {
	$quevedo_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $quevedo_site_ids as $quevedo_site_id ) {
		switch_to_blog( $quevedo_site_id );
		quevedo_remove_writer_role();
		restore_current_blog();
	}
} else {
	quevedo_remove_writer_role();
}
