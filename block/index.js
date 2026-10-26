/**
 * Junocal Booking block: the editor placeholder and its settings.
 *
 * Plain JavaScript on WordPress's own packages, so there is no build step.
 * The live widget renders on the published page; the editor shows a summary
 * instead of loading Junocal's booking frame.
 */
( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const {
		ExternalLink,
		Notice,
		PanelBody,
		Placeholder,
		RangeControl,
		SelectControl,
		TextControl,
	} = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __, _n, sprintf } = wp.i18n;

	const ORIGIN = 'https://junocal.com';
	const data = window.junocalBooking || {};
	const RESERVED_PATHS = [ 'about', 'accept', 'admin', 'api', 'app', 'auth', 'blog', 'c', 'claim', 'compare', 'contact', 'features', 'help', 'integrations', 'login', 'onboarding', 'ops', 'p', 'pricing', 'privacy', 'r', 'signup', 'staff', 'support', 'terms', 'u', 'w' ];
	const VIEWS = [
		{ value: 'booking', label: __( 'Full booking page', 'junocal-booking' ) },
		{ value: 'schedule', label: __( 'Schedule', 'junocal-booking' ) },
		{ value: 'courses', label: __( 'Courses', 'junocal-booking' ) },
		{ value: 'packs', label: __( 'Class packs', 'junocal-booking' ) },
		{ value: 'memberships', label: __( 'Memberships', 'junocal-booking' ) },
		{ value: 'appointments', label: __( 'Appointments', 'junocal-booking' ) },
		{ value: 'enquiry', label: __( 'Lead form', 'junocal-booking' ) },
	];

	// Same rules as junocal_booking_parse_studio() in includes/embed.php.
	function parseStudio( input ) {
		let value = String( input || '' ).trim();
		const pasted = value.match( /data-junocal-studio\s*=\s*["']([^"']*)["']/ );
		if ( pasted ) {
			value = pasted[ 1 ].trim();
		}
		if ( value.indexOf( '/' ) >= 0 || value.indexOf( '.' ) >= 0 ) {
			let url;
			try {
				url = new URL( /^https?:\/\//i.test( value ) ? value : 'https://' + value.replace( /^\/+/, '' ) );
			} catch ( error ) {
				return '';
			}
			const host = url.hostname.toLowerCase();
			if ( host !== 'junocal.com' && host !== 'www.junocal.com' ) {
				return '';
			}
			const segments = url.pathname.split( '/' ).filter( Boolean );
			if ( segments[ 0 ] === 'embed' ) {
				segments.shift();
			}
			value = segments[ 0 ] || '';
		}
		const slug = value.toLowerCase();
		return /^[a-z0-9][a-z0-9-]{1,62}[a-z0-9]$/.test( slug ) && RESERVED_PATHS.indexOf( slug ) < 0 ? slug : '';
	}

	function Edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps();
		const own = attributes.studio.trim();
		const studio = own ? parseStudio( own ) : data.defaultStudio || '';
		const view = VIEWS.find( ( item ) => item.value === attributes.view ) || VIEWS[ 0 ];

		const details = [ view.label ];
		if ( attributes.view === 'schedule' ) {
			/* translators: %d: number of days of classes shown. */
			details.push( sprintf( _n( '%d day', '%d days', attributes.days, 'junocal-booking' ), attributes.days ) );
		}
		if ( attributes.theme === 'dark' ) {
			details.push( __( 'Dark', 'junocal-booking' ) );
		}

		let missing = '';
		if ( ! studio ) {
			missing = own
				? __( 'This isn’t a Junocal booking link. Use a link like https://junocal.com/your-page.', 'junocal-booking' )
				: __( 'Add your Junocal booking link in the block settings, or set a default under Settings → Junocal Booking.', 'junocal-booking' );
		}

		const controls = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Booking widget', 'junocal-booking' ) },
				el( TextControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'Booking page link', 'junocal-booking' ),
					value: attributes.studio,
					placeholder: data.defaultStudio ? ORIGIN + '/' + data.defaultStudio : 'https://junocal.com/your-page',
					help: data.defaultStudio
						? __( 'Leave empty to use your default booking link.', 'junocal-booking' )
						: __( 'The link to your Junocal booking page.', 'junocal-booking' ),
					onChange: ( value ) => setAttributes( { studio: value } ),
				} ),
				el( SelectControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'What to show', 'junocal-booking' ),
					value: attributes.view,
					options: VIEWS,
					onChange: ( value ) => setAttributes( { view: value } ),
				} ),
				attributes.view === 'schedule' &&
					el( RangeControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Days of classes', 'junocal-booking' ),
						min: 1,
						max: 30,
						value: attributes.days,
						onChange: ( value ) => setAttributes( { days: value || 7 } ),
					} ),
				el( SelectControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'Theme', 'junocal-booking' ),
					value: attributes.theme,
					options: [
						{ value: 'light', label: __( 'Light', 'junocal-booking' ) },
						{ value: 'dark', label: __( 'Dark', 'junocal-booking' ) },
					],
					onChange: ( value ) => setAttributes( { theme: value } ),
				} ),
				el( SelectControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __( 'When clients book', 'junocal-booking' ),
					value: attributes.navigation,
					options: [
						{ value: 'new-tab', label: __( 'Open checkout in a new tab', 'junocal-booking' ) },
						{ value: 'same-tab', label: __( 'Continue in the same tab', 'junocal-booking' ) },
					],
					help: __( 'Clients browse your offerings here. Registration and payment open on your secure booking page.', 'junocal-booking' ),
					onChange: ( value ) => setAttributes( { navigation: value } ),
				} ),
				data.settingsUrl &&
					el( ExternalLink, { href: data.settingsUrl }, __( 'Junocal Booking settings', 'junocal-booking' ) )
			)
		);

		const body = studio
			? el(
				'div',
				{ className: 'junocal-booking-placeholder__body' },
				el( 'p', { className: 'junocal-booking-placeholder__summary' }, details.join( ' · ' ) ),
				el( 'p', { className: 'junocal-booking-placeholder__note' }, __( 'The live booking widget shows on the published page.', 'junocal-booking' ) ),
				el( ExternalLink, { href: ORIGIN + '/' + studio }, 'junocal.com/' + studio )
			)
			: el( Notice, { status: 'warning', isDismissible: false }, missing );

		return el(
			Fragment,
			null,
			controls,
			el(
				'div',
				blockProps,
				el(
					Placeholder,
					{
						className: 'junocal-booking-placeholder',
						icon: data.wordmark
							? el( 'img', { className: 'junocal-booking-placeholder__wordmark', src: data.wordmark, alt: 'Junocal', width: 90, height: 27 } )
							: 'calendar-alt',
						label: data.wordmark ? __( 'Booking', 'junocal-booking' ) : __( 'Junocal Booking', 'junocal-booking' ),
					},
					body
				)
			)
		);
	}

	registerBlockType( 'junocal/booking', {
		edit: Edit,
		save: () => null,
	} );
}( window.wp ) );
