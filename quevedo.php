<?php
/**
 * Plugin Name: Quevedo
 * Description: Quevedo is a set of tools aimed at those authors, writers or bloggers who want to use WordPress for writing. It removes some unnecessary features for single-author sites and improves SEO, but without complications.
 * Version: 1.5
 * Author: Nilo Velez
 * Author URI: https://www.nilovelez.com
 * Text Domain: quevedo
 * Requires at least: 5.9
 * Requires PHP: 8.2

 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html

 * @package    WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version, used to refresh the cached admin files. Keep it in sync with the header.
 */
const VERSION = '1.5';

/**
 * Global settings array for the plugin
 *
 * @var array
 */
$quevedo_settings = array();

/**
 * Global features array for the plugin
 *
 * @var array
 */
$quevedo_features_array = array();

add_action(
	'init',
	function () {
		global $quevedo_settings, $quevedo_features_array;

		$quevedo_features_array = array(
			'disable_tags'            => array(
				'title'       => __( 'Disable post tags', 'quevedo' ),
				'description' => __( 'If not used properly, post tags can create a lot of duplicate content in your site. This feature hides them and redirects tag archives to your homepage.', 'quevedo' ),
			),
			'disable_formats'         => array(
				'title'       => __( 'Disable post formats', 'quevedo' ),
				'description' => __( 'If you are not using post formats, they only add clutter to the post editor.', 'quevedo' ),
			),
			'disable_author_archives' => array(
				'title'       => __( 'Disable author archives', 'quevedo' ),
				'description' => __( 'If you have a single-user blog, the author archive will be exactly the same as your homepage. This could lead to duplicate content SEO issues.', 'quevedo' ),
			),
			'disable_date_archives'   => array(
				'title'       => __( 'Disable date archives', 'quevedo' ),
				'description' => __( 'Date archive pages (year, month and day) can create duplicate or thin content on personal blogs. This feature redirects them to your homepage.', 'quevedo' ),
			),
			'redirect_attachments'    => array(
				'title'       => __( 'Disable attachment pages', 'quevedo' ),
				'description' => __( 'WordPress can create a page for each uploaded file, which adds a lot of thin content. This feature redirects those pages to the file itself, as WordPress does by default on sites created with version 6.4 or later.', 'quevedo' ),
			),
			'simplify_editor_blocks'  => array(
				'title'       => __( 'Simplify editor blocks', 'quevedo' ),
				'description' => __( 'When editing a blog post, the available blocks are reduced to: paragraph, heading, list, image, quote, separator, code, preformatted.', 'quevedo' ),
			),
		);

		// Prototype of the writing editor.
		require plugin_dir_path( __FILE__ ) . 'writer/writer.php';

		if ( is_admin() ) {
			require plugin_dir_path( __FILE__ ) . 'class-notice.php';
			require plugin_dir_path( __FILE__ ) . 'notice-functions.php';
			add_action(
				'admin_menu',
				function () {
					global $pagenow;
					$settings_url = admin_url( 'admin.php?page=quevedo' );

					// The settings were in the Tools menu until version 1.5.
					if ( 'tools.php' === $pagenow && 'quevedo' === filter_input( INPUT_GET, 'page' ) ) {
						wp_safe_redirect( $settings_url );
						exit;
					}

					$settings_hook = add_submenu_page(
						'quevedo-writer',
						__( 'Quevedo Settings', 'quevedo' ),
						__( 'Quevedo Settings', 'quevedo' ),
						'manage_options',
						'quevedo',
						__NAMESPACE__ . '\submenu_page_callback'
					);
					if ( $settings_hook ) {
						add_action( 'admin_print_styles-' . $settings_hook, __NAMESPACE__ . '\enqueue_settings_assets' );
					}
				}
			);

			// Add "settings" link to Quevedo in the plugin list.
			add_filter(
				'plugin_action_links',
				function ( $plugin_actions, $plugin_file ) {
					$new_actions = array();
					if ( basename( __DIR__ ) . '/quevedo.php' === $plugin_file ) {
						$settings_url               = esc_url( admin_url( 'admin.php?page=quevedo' ) );
						$new_actions['sc_settings'] = '<a href="' . $settings_url . '">' . __( 'Settings', 'quevedo' ) . '</a>';
					}
					return array_merge( $new_actions, $plugin_actions );
				},
				10,
				2
			);

			/* Sanitization not needed, only used to check if form has been submitted */
			$quevedo_can_save = current_user_can( 'manage_options' );
			if ( $quevedo_can_save && filter_input( INPUT_POST, 'quevedo_features_saved' ) !== null ) {
				check_admin_referer( 'quevedo-features-save' );

				/* Sanitization not needed, values are checked against a valid options array */
				$options = filter_input(
					INPUT_POST,
					'featureEnabled',
					FILTER_DEFAULT,
					FILTER_FORCE_ARRAY
				);
				save_features( $options );
			}

			if ( $quevedo_can_save && filter_input( INPUT_POST, 'quevedo_thumbnail_saved' ) !== null ) {
				check_admin_referer( 'quevedo-thumbnail-save' );

				$thumbnail_id = filter_input(
					INPUT_POST,
					'quevedo_thumbnail_id',
					FILTER_VALIDATE_INT
				);
				// Anything that is not a number is ignored, so that it does not remove the image.
				if ( is_int( $thumbnail_id ) ) {
					save_thumbnail_settings( $thumbnail_id );
				}
			}
		}
		read_settings();
		require plugin_dir_path( __FILE__ ) . 'quevedo-actions.php';
		require plugin_dir_path( __FILE__ ) . 'quevedo-shortcodes.php';
	}
);

/**
 * Loads the settings page styles and, if it has a default featured image, the
 * script to change it.
 */
function enqueue_settings_assets() {
	global $quevedo_settings;

	wp_enqueue_style(
		'quevedo-admin',
		plugin_dir_url( __FILE__ ) . 'admin/quevedo-admin.css',
		array(),
		VERSION
	);
	if ( 0 === $quevedo_settings['thumbnail'] ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script(
		'quevedo-admin',
		plugin_dir_url( __FILE__ ) . 'admin/quevedo-admin.js',
		array( 'jquery', 'media-editor' ),
		VERSION,
		true
	);
	wp_localize_script(
		'quevedo-admin',
		'quevedoAdmin',
		array(
			'defaultThumbnail'  => plugin_dir_url( __FILE__ ) . 'img/no-image.svg',
			'selectImageTitle'  => __( 'Select default image', 'quevedo' ),
			'selectImageButton' => __( 'Use this image', 'quevedo' ),
		)
	);
}

/**
 * Callback for the add_submenu_page function.
 */
function submenu_page_callback() {
	global $quevedo_settings, $quevedo_features_array;
	read_settings();
	include plugin_dir_path( __FILE__ ) . 'admin-content.php';
}

/**
 * Returns an array with the plugin settings, defaults to blank array.
 */
function read_settings() {
	global $quevedo_settings;
	$quevedo_settings = array(
		'features'  => get_option( 'quevedo_features', array() ),
		'thumbnail' => intval( get_option( 'quevedo_thumbnail', 0 ) ),
	);
}

/**
 * Saves Quevedo features options to database
 *
 * @param array $options options array, normally $_POST.
 */
function save_features( $options = array() ) {
	global $quevedo_settings, $quevedo_features_array;
	if ( null === $options ) {
		$options = array();
	}

	read_settings();
	$valid_options = array_keys( $quevedo_features_array );
	$options       = array_values( array_intersect( (array) $options, $valid_options ) );

	if ( count( $options ) > 0 ) {
		$num_options = count( $options );
		for ( $i = 0; $i < $num_options; $i++ ) {
			$options[ $i ] = sanitize_text_field( $options[ $i ] );
		}
		if ( is_equal_array( $quevedo_settings['features'], $options ) ) {
			save_no_changes_notice();
			return true;
		}

		if ( update_option( 'quevedo_features', $options ) ) {
			$quevedo_settings['features'] = $options;
			save_success_notice();
			return true;
		} else {
			save_error_notice();
			return false;
		}
	} elseif ( count( $quevedo_settings['features'] ) > 0 ) {
		if ( delete_option( 'quevedo_features' ) ) {
			$quevedo_settings['features'] = array();
			save_success_notice();
			return true;
		} else {
			save_error_notice();
			return false;
		}
	}
	save_no_changes_notice();
	return true;
}

/**
 * Saves the default featured image. This option is deprecated: it can be changed
 * or removed, but not set on a site that does not have it.
 *
 * @param int $thumbnail_id Attachment ID for the default featured image, 0 to remove it.
 */
function save_thumbnail_settings( $thumbnail_id = 0 ) {
	global $quevedo_settings;
	read_settings();

	$thumbnail_id = intval( $thumbnail_id );
	if ( 0 === $quevedo_settings['thumbnail'] || $thumbnail_id === $quevedo_settings['thumbnail'] ) {
		save_no_changes_notice();
		return true;
	}

	if ( 0 === $thumbnail_id ) {
		$saved = delete_option( 'quevedo_thumbnail' );
	} else {
		$saved = update_option( 'quevedo_thumbnail', $thumbnail_id );
	}

	if ( ! $saved ) {
		save_error_notice();
		return false;
	}
	$quevedo_settings['thumbnail'] = $thumbnail_id;
	save_success_notice();
	return true;
}


/* utils */

/**
 * Checks if two arrays are exactly equal
 *
 * @param array $a first array to compare.
 * @param array $b second array to compare.
 */
function is_equal_array( $a, $b ) {
	return (
	is_array( $a ) && is_array( $b ) &&
	count( $a ) === count( $b ) &&
	array_diff( $a, $b ) === array_diff( $b, $a )
	);
}
