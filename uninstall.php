<?php
/**
 * Removes the plugin's settings when it is deleted from the Plugins screen.
 *
 * @package JunocalBooking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $junocal_booking_site_id ) {
		switch_to_blog( $junocal_booking_site_id );
		delete_option( 'junocal_booking_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'junocal_booking_settings' );
}
