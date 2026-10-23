<?php
/**
 * Embed markup shared by the block and the shortcode.
 *
 * Mirrors the code from Junocal's embed page (Storefront → Embed): a
 * placeholder that Junocal's widget.js turns into the booking frame, a
 * crawlable fallback link, and the optional credit line.
 *
 * @package JunocalBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Paths on junocal.com that are Junocal's own pages, not studio booking pages.
 */
const JUNOCAL_BOOKING_RESERVED_PATHS = array( 'about', 'accept', 'admin', 'api', 'app', 'auth', 'blog', 'c', 'claim', 'compare', 'contact', 'features', 'help', 'integrations', 'login', 'onboarding', 'ops', 'p', 'pricing', 'privacy', 'r', 'signup', 'staff', 'support', 'terms', 'u', 'w' );

/**
 * What the widget can show, keyed by its data-junocal-view value.
 *
 * @return array<string, string>
 */
function junocal_booking_views() {
	return array(
		'booking'      => __( 'Full booking page', 'junocal-booking' ),
		'schedule'     => __( 'Schedule', 'junocal-booking' ),
		'courses'      => __( 'Courses', 'junocal-booking' ),
		'packs'        => __( 'Class packs', 'junocal-booking' ),
		'memberships'  => __( 'Memberships', 'junocal-booking' ),
		'appointments' => __( 'Appointments', 'junocal-booking' ),
		'enquiry'      => __( 'Lead form', 'junocal-booking' ),
	);
}

/**
 * Turns a booking link, a bare studio slug or pasted embed code into a slug.
 *
 * @param string $value What the site owner entered.
 * @return string The studio slug, or '' when the value isn't a Junocal booking link.
 */
function junocal_booking_parse_studio( $value ) {
	$value = trim( (string) $value );

	if ( preg_match( '/data-junocal-studio\s*=\s*["\']([^"\']*)["\']/', $value, $match ) ) {
		$value = trim( $match[1] );
	}

	if ( false !== strpos( $value, '/' ) || false !== strpos( $value, '.' ) ) {
		$url  = preg_match( '#^https?://#i', $value ) ? $value : 'https://' . ltrim( $value, '/' );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( 'junocal.com' !== $host && 'www.junocal.com' !== $host ) {
			return '';
		}
		$segments = array_values( array_filter( explode( '/', (string) wp_parse_url( $url, PHP_URL_PATH ) ), 'strlen' ) );
		// Links copied from inside the booking frame start with /embed/.
		if ( isset( $segments[0] ) && 'embed' === $segments[0] ) {
			array_shift( $segments );
		}
		$value = isset( $segments[0] ) ? $segments[0] : '';
	}

	$slug = strtolower( $value );
	if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{1,62}[a-z0-9]$/', $slug ) || in_array( $slug, JUNOCAL_BOOKING_RESERVED_PATHS, true ) ) {
		return '';
	}

	return $slug;
}

/**
 * Normalises block attributes or shortcode attributes, the way widget.js reads them.
 *
 * @param array $args Raw attributes.
 * @return array{studio: string, invalid: bool, view: string, days: int, theme: string, navigation: string}
 */
function junocal_booking_embed_options( $args ) {
	$args      = is_array( $args ) ? $args : array();
	$requested = isset( $args['studio'] ) && is_scalar( $args['studio'] ) ? trim( (string) $args['studio'] ) : '';
	$studio    = '' === $requested ? junocal_booking_get_settings()['studio'] : junocal_booking_parse_studio( $requested );
	$view      = isset( $args['view'] ) && is_string( $args['view'] ) ? $args['view'] : '';
	$days      = isset( $args['days'] ) && is_numeric( $args['days'] ) ? (int) $args['days'] : 7;

	return array(
		'studio'     => $studio,
		'invalid'    => '' !== $requested && '' === $studio,
		'view'       => array_key_exists( $view, junocal_booking_views() ) ? $view : 'booking',
		'days'       => min( max( $days, 1 ), 30 ),
		'theme'      => isset( $args['theme'] ) && 'dark' === $args['theme'] ? 'dark' : 'light',
		'navigation' => isset( $args['navigation'] ) && 'same-tab' === $args['navigation'] ? 'same-tab' : 'new-tab',
	);
}

/**
 * Builds the widget markup and enqueues the loader.
 *
 * @param array $args Block attributes or shortcode attributes.
 * @return string HTML, or '' for visitors when no studio is set.
 */
function junocal_booking_embed_markup( $args ) {
	$options = junocal_booking_embed_options( $args );

	if ( '' === $options['studio'] ) {
		return junocal_booking_setup_hint( $options['invalid'] );
	}

	wp_enqueue_script( 'junocal-booking-widget' );

	// Same attributes, defaults and order as the embed page's code.
	$attributes = array(
		'data-junocal-studio' => $options['studio'],
		'data-junocal-view'   => $options['view'],
	);
	if ( 'dark' === $options['theme'] ) {
		$attributes['data-junocal-theme'] = 'dark';
	}
	if ( 'schedule' === $options['view'] && 7 !== $options['days'] ) {
		$attributes['data-junocal-days'] = (string) $options['days'];
	}
	$attributes['data-junocal-header']     = 'hide';
	$attributes['data-junocal-navigation'] = $options['navigation'];
	// Lets widget.js apply WordPress's display rules. It changes nothing today.
	$attributes['data-junocal-host'] = 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- A lowercase attribute value, not prose.

	$attribute_html = '';
	foreach ( $attributes as $name => $value ) {
		$attribute_html .= sprintf( ' %s="%s"', $name, esc_attr( $value ) );
	}

	$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$label     = '' === trim( $site_name )
		? __( 'Book online', 'junocal-booking' )
		/* translators: %s: the site's name. */
		: sprintf( __( 'Book %s online', 'junocal-booking' ), $site_name );

	$html = sprintf(
		'<div%1$s><a data-junocal-fallback href="%2$s">%3$s</a></div>',
		$attribute_html,
		esc_url( JUNOCAL_BOOKING_ORIGIN . '/' . $options['studio'] ),
		esc_html( $label )
	);

	// The credit is opt-in. It must sit right after the placeholder: widget.js
	// then leaves out the frame's own credit, and removes this one if the
	// studio has hidden Junocal branding.
	if ( junocal_booking_get_settings()['credit'] ) {
		$html .= sprintf(
			'<p data-junocal-credit style="%1$s">%2$s</p>',
			esc_attr( 'margin:8px 0 0;font:12px/1.5 system-ui,sans-serif;text-align:right;color:#5F6368' ),
			sprintf(
				/* translators: %s: a link to junocal.com reading "Junocal". */
				esc_html__( 'Online booking by %s', 'junocal-booking' ),
				sprintf( '<a href="%1$s" style="%2$s">Junocal</a>', esc_url( JUNOCAL_BOOKING_ORIGIN ), esc_attr( 'color:#151719' ) )
			)
		);
	}

	return $html;
}

/**
 * Tells people who can edit the page why no widget shows. Visitors see nothing.
 *
 * @param bool $invalid Whether the widget set a studio link that isn't valid.
 * @return string
 */
function junocal_booking_setup_hint( $invalid ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return '';
	}

	$message = $invalid
		? __( 'Junocal Booking: this widget’s link isn’t a Junocal booking link. Use a link like https://junocal.com/your-page.', 'junocal-booking' )
		: __( 'Junocal Booking: add your Junocal booking link under Settings → Junocal Booking.', 'junocal-booking' );

	return '<p class="junocal-booking-setup">' . esc_html( $message ) . '</p>';
}

/**
 * Renders the Junocal Booking block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function junocal_booking_render_block( $attributes ) {
	$markup = junocal_booking_embed_markup( $attributes );

	return '' === $markup ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $markup . '</div>';
}

/**
 * Renders the [junocal] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function junocal_booking_shortcode( $atts ) {
	$atts   = shortcode_atts(
		array(
			'studio'     => '',
			'view'       => 'booking',
			'days'       => '7',
			'theme'      => 'light',
			'navigation' => 'new-tab',
		),
		$atts,
		'junocal'
	);
	$markup = junocal_booking_embed_markup( $atts );

	return '' === $markup ? '' : '<div class="junocal-booking">' . $markup . '</div>';
}
