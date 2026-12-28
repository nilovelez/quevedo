<?php
/**
 * Strings to translate that are not in the rest of the code.
 *
 * The plugin does not load this file or show these strings. They are here so
 * that translate.wordpress.org finds them.
 *
 * @package    WordPress
 * @subpackage Quevedo
 */

namespace quevedo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The phrases of the banner in the plugin directory, to make it in other languages.
return array(
	/* translators: Subtitle of the banner. "Quevedo" appears above it, in large letters. */
	_x( 'WordPress for writers', 'Plugin directory banner', 'quevedo' ),
	/* translators: One line of the banner. Please keep it short. */
	_x( 'A distraction-free editor that saves as you type', 'Plugin directory banner', 'quevedo' ),
	/* translators: One line of the banner. Please keep it short. "Writing Room" is the name of a screen of the plugin. */
	_x( 'A Writing Room for your unfinished work', 'Plugin directory banner', 'quevedo' ),
	/* translators: One line of the banner. Please keep it short. */
	_x( 'When you finish, your text moves to the block editor', 'Plugin directory banner', 'quevedo' ),
);
