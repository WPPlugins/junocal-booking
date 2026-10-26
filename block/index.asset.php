<?php
/**
 * Dependencies of the block's editor script, written by hand because the
 * script needs no build step.
 *
 * @package JunocalBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => '1.0.1',
);
