<?php
/**
 * The settings of the writing editor, kept for each user. All of them go in a
 * single user meta. For now there is only one: the theme. Experimental.
 *
 * @package WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EDITOR_SETTINGS_META = 'quevedo_editor_settings';
const EDITOR_THEMES        = array( 'light', 'sepia', 'dark' );

/**
 * Returns the editor settings of the current user, complete and valid.
 *
 * @return array
 */
function get_editor_settings() {
	$settings = array( 'theme' => 'light' );
	$saved    = get_user_meta( get_current_user_id(), EDITOR_SETTINGS_META, true );
	if ( is_array( $saved ) && isset( $saved['theme'] ) && in_array( $saved['theme'], EDITOR_THEMES, true ) ) {
		$settings['theme'] = $saved['theme'];
	}
	return $settings;
}

// The editor saves them through the REST API, in the user's own profile.
register_meta(
	'user',
	EDITOR_SETTINGS_META,
	array(
		'type'         => 'object',
		'single'       => true,
		'show_in_rest' => array(
			'schema' => array(
				// Without this, they would be public in the list of authors.
				'context'              => array( 'edit' ),
				'properties'           => array(
					'theme' => array(
						'type' => 'string',
						'enum' => EDITOR_THEMES,
					),
				),
				'additionalProperties' => false,
			),
		),
	)
);
