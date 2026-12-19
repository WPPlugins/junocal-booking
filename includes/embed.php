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
const JUNOCAL_BOOKING_RESERVED_PATHS = array( 'about', 'accept', 'account', 'admin', 'ai', 'alternatives', 'api', 'app', 'au', 'auth', 'blog', 'brand-lab', 'c', 'changelog', 'claim', 'compare', 'contact', 'downloads', 'embed', 'features', 'for', 'g', 'glossary', 'help', 'how-it-works', 'integrations', 'learn', 'login', 'marketing', 'mfa', 'migrate', 'mobile', 'onboarding', 'ops', 'p', 'pricing', 'privacy', 'promise', 'pwa-icon', 'r', 'research', 'security', 'signup', 'site-map', 'solutions', 'staff', 'status', 'support', 'terms', 'tools', 'u', 'uk', 'w', 'waitlist', 'wix' );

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
 * Booking page tabs, in the booking page's default order.
 *
 * @return array<string, string>
 */
function junocal_booking_sections() {
	return array(
		'schedule'     => __( 'Classes', 'junocal-booking' ),
		'appointments' => __( 'Appointments', 'junocal-booking' ),
		'courses'      => __( 'Courses', 'junocal-booking' ),
		'pricing'      => __( 'Plans & packs', 'junocal-booking' ),
		'store'        => __( 'Shop', 'junocal-booking' ),
		'about'        => __( 'About', 'junocal-booking' ),
	);
}

/**
 * A six-digit hex colour, or '' for anything else. Three-digit colours are expanded.
 *
 * @param mixed $value A colour from the block or shortcode.
 * @return string
 */
function junocal_booking_hex_color( $value ) {
	$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
	if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $match ) ) {
		$value = '#' . $match[1] . $match[1] . $match[2] . $match[2] . $match[3] . $match[3];
	}

	return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : '';
}

/**
 * Picks an allowed value, or the default.
 *
 * @param array  $args    Raw attributes.
 * @param string $key     Attribute name.
 * @param array  $allowed Allowed values; the first is the default.
 * @return string
 */
function junocal_booking_choice( $args, $key, $allowed ) {
	return isset( $args[ $key ] ) && is_string( $args[ $key ] ) && in_array( $args[ $key ], $allowed, true ) ? $args[ $key ] : $allowed[0];
}

/**
 * Normalises block attributes or shortcode attributes, the way widget.js reads them.
 *
 * Block attributes use camelCase (showName, pageLayout, combined); the
 * shortcode uses the embed code's names (header, sections, catalog).
 *
 * @param array $args Raw attributes.
 * @return array<string, mixed>
 */
function junocal_booking_embed_options( $args ) {
	$args      = is_array( $args ) ? $args : array();
	$requested = isset( $args['studio'] ) && is_scalar( $args['studio'] ) ? trim( (string) $args['studio'] ) : '';
	$studio    = '' === $requested ? junocal_booking_get_settings()['studio'] : junocal_booking_parse_studio( $requested );
	$view      = isset( $args['view'] ) && is_string( $args['view'] ) ? $args['view'] : '';
	$view      = array_key_exists( $view, junocal_booking_views() ) ? $view : 'booking';
	$days      = isset( $args['days'] ) && is_numeric( $args['days'] ) ? (int) $args['days'] : 7;

	$background = isset( $args['background'] ) && 'transparent' === $args['background'] ? 'transparent' : junocal_booking_hex_color( isset( $args['background'] ) ? $args['background'] : '' );
	$show_name  = ( isset( $args['showName'] ) && true === $args['showName'] ) || ( isset( $args['header'] ) && 'show' === $args['header'] );

	// Booking page tabs: the block's "Customise this embed" choice, or a
	// shortcode that lists its sections.
	$sections = array();
	$start    = '';
	$combined = false;
	$custom   = 'booking' === $view && (
		( isset( $args['pageLayout'] ) && 'custom' === $args['pageLayout'] )
		|| ( ! isset( $args['pageLayout'] ) && isset( $args['sections'] ) && is_string( $args['sections'] ) && '' !== trim( $args['sections'] ) )
	);
	if ( $custom ) {
		$combined = isset( $args['combined'] ) ? (bool) $args['combined'] : ( isset( $args['catalog'] ) && 'unified' === $args['catalog'] );
		$allowed  = array_keys( junocal_booking_sections() );
		$wanted   = isset( $args['sections'] ) && is_string( $args['sections'] ) ? explode( ',', strtolower( $args['sections'] ) ) : array();
		foreach ( $wanted as $section ) {
			$section = trim( $section );
			if ( in_array( $section, $allowed, true ) && ! in_array( $section, $sections, true ) && ! ( $combined && 'courses' === $section ) ) {
				$sections[] = $section;
			}
		}
		if ( empty( $sections ) ) {
			$sections = array( 'schedule', 'pricing', 'appointments', 'store' );
		}
		$start = isset( $args['start'] ) && is_string( $args['start'] ) && in_array( $args['start'], $sections, true ) ? $args['start'] : $sections[0];
	}

	return array(
		'studio'     => $studio,
		'invalid'    => '' !== $requested && '' === $studio,
		'view'       => $view,
		'timetable'  => 'schedule' === $view && isset( $args['display'] ) && 'timetable' === $args['display'],
		'days'       => min( max( $days, 1 ), 30 ),
		'theme'      => isset( $args['theme'] ) && 'dark' === $args['theme'] ? 'dark' : 'light',
		'navigation' => isset( $args['navigation'] ) && 'same-tab' === $args['navigation'] ? 'same-tab' : 'new-tab',
		'header'     => $show_name ? 'show' : 'hide',
		'layout'     => junocal_booking_choice( $args, 'layout', array( 'list', 'cards' ) ),
		'density'    => junocal_booking_choice( $args, 'density', array( 'comfortable', 'compact' ) ),
		'radius'     => junocal_booking_choice( $args, 'radius', array( 'soft', 'square', 'round' ) ),
		'font'       => junocal_booking_choice( $args, 'font', array( 'sans', 'serif' ) ),
		'background' => $background,
		'accent'     => junocal_booking_hex_color( isset( $args['accent'] ) ? $args['accent'] : '' ),
		'sections'   => implode( ',', $sections ),
		'start'      => $start,
		'catalog'    => $custom && $combined ? 'unified' : '',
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
	$attributes['data-junocal-header'] = $options['header'];
	// Layout and spacing apply to single sections, not the full booking page.
	$full_page = in_array( $options['view'], array( 'booking', 'appointments' ), true );
	$defaults  = array(
		'layout'     => $full_page ? $options['layout'] : 'list',
		'density'    => $full_page ? $options['density'] : 'comfortable',
		'radius'     => 'soft',
		'font'       => 'sans',
		'background' => '',
		'accent'     => '',
	);
	foreach ( $defaults as $key => $default ) {
		if ( $options[ $key ] !== $default ) {
			$attributes[ 'data-junocal-' . $key ] = $options[ $key ];
		}
	}
	if ( $options['timetable'] ) {
		$attributes['data-junocal-display'] = 'timetable';
		unset( $attributes['data-junocal-accent'] );
	} else {
		$attributes['data-junocal-navigation'] = $options['navigation'];
	}
	if ( '' !== $options['sections'] ) {
		$attributes['data-junocal-sections'] = $options['sections'];
		$attributes['data-junocal-start']    = $options['start'];
		if ( '' !== $options['catalog'] ) {
			$attributes['data-junocal-catalog'] = $options['catalog'];
		}
	}
	// Lets widget.js apply WordPress's display rules and tells Junocal the widget came from this plugin.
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

	// Like the embed page's code, the fallback link follows the navigation choice.
	$target = 'new-tab' === $options['navigation'] ? ' target="_blank" rel="noopener"' : '';
	$url    = JUNOCAL_BOOKING_ORIGIN . '/' . $options['studio'];
	if ( $options['timetable'] ) {
		$url    = JUNOCAL_BOOKING_ORIGIN . '/embed/' . $options['studio'] . '/schedule?display=timetable&days=' . $options['days'];
		$target = '';
		$label  = __( 'View timetable', 'junocal-booking' );
	}
	$html = sprintf(
		'<div%1$s><a data-junocal-fallback href="%2$s"%3$s>%4$s</a></div>',
		$attribute_html,
		esc_url( $url ),
		$target,
		esc_html( $label )
	);

	// The credit is opt-in. It must sit right after the placeholder: widget.js
	// then leaves out the frame's own credit, and removes this one if the
	// studio has hidden Junocal branding.
	if ( junocal_booking_get_settings()['credit'] ) {
		$html .= sprintf(
			'<p data-junocal-credit style="%1$s">%2$s</p>',
			esc_attr( 'margin:8px 0 0;font:12px/1.5 system-ui,sans-serif;text-align:center;color:#5F6368' ),
			sprintf(
				/* translators: %s: a link to junocal.com reading "Junocal". */
				$options['timetable'] ? esc_html__( 'Timetable by %s', 'junocal-booking' ) : esc_html__( 'Online booking by %s', 'junocal-booking' ),
				sprintf( '<a href="%1$s" target="_blank" rel="noopener" style="%2$s">Junocal</a>', esc_url( JUNOCAL_BOOKING_ORIGIN ), esc_attr( 'color:#151719' ) )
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

	return sprintf(
		'<p class="junocal-booking-setup" style="%1$s">%2$s</p>',
		esc_attr( 'padding:12px 16px;border:1px dashed #949494;border-radius:4px;font:14px/1.5 system-ui,sans-serif;color:#1e1e1e;background:#f6f7f7' ),
		esc_html( $message )
	);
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
			'display'    => 'book',
			'theme'      => 'light',
			'navigation' => 'new-tab',
			'header'     => 'hide',
			'layout'     => 'list',
			'density'    => 'comfortable',
			'radius'     => 'soft',
			'font'       => 'sans',
			'background' => '',
			'accent'     => '',
			'sections'   => '',
			'start'      => '',
			'catalog'    => '',
		),
		$atts,
		'junocal'
	);
	$markup = junocal_booking_embed_markup( $atts );

	return '' === $markup ? '' : '<div class="junocal-booking">' . $markup . '</div>';
}
