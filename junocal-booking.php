<?php
/**
 * Plugin Name:       Junocal Booking – Class Schedule for Solo Instructors and Studios
 * Description:       Add your Junocal booking page, class schedule, courses, packs, memberships, appointments or lead form to any page with a block or the [junocal] shortcode.
 * Version:           1.0.4
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Junocal Team
 * Author URI:        https://junocal.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       junocal-booking
 *
 * @package JunocalBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JUNOCAL_BOOKING_VERSION', '1.0.4' );
define( 'JUNOCAL_BOOKING_FILE', __FILE__ );
define( 'JUNOCAL_BOOKING_ORIGIN', 'https://junocal.com' );

require_once __DIR__ . '/includes/embed.php';
require_once __DIR__ . '/includes/settings.php';

add_action( 'init', 'junocal_booking_init' );
add_action( 'enqueue_block_editor_assets', 'junocal_booking_editor_data' );

/**
 * Registers the widget loader, the block and the shortcode.
 *
 * The loader is Junocal's own embed script. It is only enqueued on pages where
 * a block or shortcode renders, and it works out the booking frame's origin
 * from its own URL, so it has to load from junocal.com.
 */
function junocal_booking_init() {
	wp_register_script(
		'junocal-booking-widget',
		JUNOCAL_BOOKING_ORIGIN . '/widget.js',
		array(),
		JUNOCAL_BOOKING_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);

	register_block_type(
		__DIR__ . '/block',
		array( 'render_callback' => 'junocal_booking_render_block' )
	);

	add_shortcode( 'junocal', 'junocal_booking_shortcode' );
}

/**
 * Gives the block editor the default studio, the credit setting and the wordmark.
 */
function junocal_booking_editor_data() {
	$settings = junocal_booking_get_settings();
	$data     = array(
		'defaultStudio' => $settings['studio'],
		'credit'        => $settings['credit'],
		'settingsUrl'   => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=junocal-booking' ) : '',
		'wordmark'      => plugins_url( 'assets/wordmark.svg', JUNOCAL_BOOKING_FILE ),
	);

	wp_add_inline_script(
		generate_block_asset_handle( 'junocal/booking', 'editorScript' ),
		'window.junocalBooking = ' . wp_json_encode( $data ) . ';',
		'before'
	);
}
