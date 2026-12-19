/**
 * Junocal Booking block: a live preview in the editor and its settings.
 *
 * Plain JavaScript on WordPress's own packages, so there is no build step.
 * The preview loads the same booking frame the published page shows, with
 * the same options, from junocal.com. It is display-only: clicks select the
 * block, and clients book on the published page.
 */
( function ( wp ) {
	'use strict';

	const { registerBlockType, registerBlockVariation } = wp.blocks;
	const blockEditor = wp.blockEditor;
	const { InspectorControls, useBlockProps } = blockEditor;
	const {
		Button,
		ColorPalette,
		ExternalLink,
		Notice,
		PanelBody,
		RangeControl,
		SelectControl,
		Spinner,
		TextControl,
		ToggleControl,
		CheckboxControl,
	} = wp.components;
	const { createElement: el, Fragment, useEffect, useRef, useState } = wp.element;
	const { __, sprintf } = wp.i18n;

	const ORIGIN = 'https://junocal.com';
	const data = window.junocalBooking || {};
	// Junocal's own pages, not studio booking pages. Same list as includes/embed.php.
	const RESERVED_PATHS = [ 'about', 'accept', 'account', 'admin', 'ai', 'alternatives', 'api', 'app', 'au', 'auth', 'blog', 'brand-lab', 'c', 'changelog', 'claim', 'compare', 'contact', 'downloads', 'embed', 'features', 'for', 'g', 'glossary', 'help', 'how-it-works', 'integrations', 'learn', 'login', 'marketing', 'mfa', 'migrate', 'mobile', 'onboarding', 'ops', 'p', 'pricing', 'privacy', 'promise', 'pwa-icon', 'r', 'research', 'security', 'signup', 'site-map', 'solutions', 'staff', 'status', 'support', 'terms', 'tools', 'u', 'uk', 'w', 'waitlist', 'wix' ];
	const VIEWS = [
		{ value: 'booking', label: __( 'Full booking page', 'junocal-booking' ) },
		{ value: 'schedule', label: __( 'Schedule', 'junocal-booking' ) },
		{ value: 'courses', label: __( 'Courses', 'junocal-booking' ) },
		{ value: 'packs', label: __( 'Class packs', 'junocal-booking' ) },
		{ value: 'memberships', label: __( 'Memberships', 'junocal-booking' ) },
		{ value: 'appointments', label: __( 'Appointments', 'junocal-booking' ) },
		{ value: 'enquiry', label: __( 'Lead form', 'junocal-booking' ) },
	];
	const SECTIONS = [
		{ value: 'schedule', label: __( 'Classes', 'junocal-booking' ) },
		{ value: 'appointments', label: __( 'Appointments', 'junocal-booking' ) },
		{ value: 'courses', label: __( 'Courses', 'junocal-booking' ) },
		{ value: 'pricing', label: __( 'Plans & packs', 'junocal-booking' ) },
		{ value: 'store', label: __( 'Shop', 'junocal-booking' ) },
		{ value: 'about', label: __( 'About', 'junocal-booking' ) },
	];
	const DEFAULT_SECTIONS = 'schedule,pricing,appointments,store';

	// The theme's colour palette. useSettings arrived in WordPress 6.5.
	const usePalette = blockEditor.useSettings
		? () => blockEditor.useSettings( 'color.palette' )[ 0 ]
		: () => blockEditor.useSetting( 'color.palette' );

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

	// Same rules as junocal_booking_hex_color(): six-digit hex or nothing.
	function hexColor( value ) {
		let color = typeof value === 'string' ? value.trim().toLowerCase() : '';
		const short = color.match( /^#([0-9a-f])([0-9a-f])([0-9a-f])$/ );
		if ( short ) {
			color = '#' + short[ 1 ] + short[ 1 ] + short[ 2 ] + short[ 2 ] + short[ 3 ] + short[ 3 ];
		}
		return /^#[0-9a-f]{6}$/.test( color ) ? color : '';
	}

	function timetableOnly( attributes ) {
		return attributes.view === 'schedule' && attributes.display === 'timetable';
	}

	function sectionList( attributes ) {
		const allowed = SECTIONS.map( ( item ) => item.value );
		const list = [];
		String( attributes.sections || '' ).split( ',' ).forEach( ( part ) => {
			const id = part.trim();
			if ( allowed.indexOf( id ) >= 0 && list.indexOf( id ) < 0 && ! ( attributes.combined && id === 'courses' ) ) {
				list.push( id );
			}
		} );
		return list.length ? list : DEFAULT_SECTIONS.split( ',' );
	}

	/**
	 * The booking frame's address for the preview: the same query widget.js
	 * builds from the published page's attributes (includes/embed.php).
	 */
	function previewUrl( studio, attributes ) {
		const view = attributes.view;
		const fullPage = view === 'booking' || view === 'appointments';
		const query = [];
		const add = ( key, value ) => query.push( key + '=' + encodeURIComponent( value ) );
		if ( view === 'schedule' ) {
			if ( attributes.display === 'timetable' ) {
				add( 'display', 'timetable' );
			}
			add( 'days', Math.min( Math.max( attributes.days || 7, 1 ), 30 ) );
		}
		if ( attributes.theme === 'dark' ) {
			add( 'theme', 'dark' );
		}
		if ( data.credit ) {
			add( 'credit', 'host' );
		}
		if ( ! timetableOnly( attributes ) && ( attributes.navigation === 'new-tab' || fullPage ) ) {
			add( 'navigation', attributes.navigation );
		}
		add( 'header', attributes.showName ? 'show' : 'hide' );
		if ( ! fullPage && attributes.layout === 'cards' ) {
			add( 'layout', 'cards' );
		}
		if ( ! fullPage && attributes.density === 'compact' ) {
			add( 'density', 'compact' );
		}
		if ( attributes.radius !== 'soft' ) {
			add( 'radius', attributes.radius );
		}
		if ( attributes.font === 'serif' ) {
			add( 'font', 'serif' );
		}
		const background = attributes.background === 'transparent' ? 'transparent' : hexColor( attributes.background );
		if ( background ) {
			add( 'background', background );
		}
		if ( ! timetableOnly( attributes ) && hexColor( attributes.accent ) ) {
			add( 'accent', hexColor( attributes.accent ) );
		}
		if ( view === 'booking' && attributes.pageLayout === 'custom' ) {
			const sections = sectionList( attributes );
			add( 'sections', sections.join( ',' ) );
			add( 'start', sections.indexOf( attributes.start ) >= 0 ? attributes.start : sections[ 0 ] );
			if ( attributes.combined ) {
				add( 'catalog', 'unified' );
			}
		}
		if ( view === 'appointments' ) {
			add( 'sections', 'appointments' );
		}
		const path = view === 'appointments' ? 'booking/appointments' : view;
		return ORIGIN + '/embed/' + encodeURIComponent( studio ) + '/' + path + ( query.length ? '?' + query.join( '&' ) : '' );
	}

	function Preview( { src, label } ) {
		const frameRef = useRef( null );
		const [ height, setHeight ] = useState( 480 );
		const [ loaded, setLoaded ] = useState( false );

		useEffect( () => {
			setLoaded( false );
		}, [ src ] );

		// The frame reports its height like it does to widget.js. The editor
		// canvas is its own iframe, so listen on the frame's own window.
		useEffect( () => {
			const frame = frameRef.current;
			const view = frame && frame.ownerDocument && frame.ownerDocument.defaultView;
			if ( ! view ) {
				return undefined;
			}
			const onMessage = ( event ) => {
				if ( event.source !== frame.contentWindow || ! event.data || event.data.type !== 'junocal:resize' ) {
					return;
				}
				const next = Number( event.data.height );
				if ( Number.isFinite( next ) ) {
					setHeight( Math.min( Math.max( Math.ceil( next ), 120 ), 2400 ) );
				}
			};
			view.addEventListener( 'message', onMessage );
			return () => view.removeEventListener( 'message', onMessage );
		}, [] );

		return el(
			'div',
			{ className: 'junocal-booking-preview' },
			! loaded && el( 'div', { className: 'junocal-booking-preview__loading' }, el( Spinner ) ),
			el( 'iframe', {
				ref: frameRef,
				src,
				title: label,
				loading: 'lazy',
				tabIndex: -1,
				style: { height: height + 'px' },
				onLoad: () => setLoaded( true ),
			} ),
			// Keeps clicks on the block, so it can be selected and moved.
			el( 'div', { className: 'junocal-booking-preview__shield', 'aria-hidden': true } )
		);
	}

	function ColorChoice( { label, mode, modes, color, onMode, onColor, palette } ) {
		return el(
			Fragment,
			null,
			el( SelectControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label,
				value: mode,
				options: modes,
				onChange: onMode,
			} ),
			mode === 'custom' &&
				el(
					'div',
					{ className: 'junocal-booking-color' },
					el( ColorPalette, {
						colors: palette || [],
						value: color,
						enableAlpha: false,
						clearable: false,
						onChange: ( value ) => onColor( hexColor( value ) ),
					} )
				)
		);
	}

	function SectionsControl( { attributes, setAttributes } ) {
		const selected = sectionList( attributes );
		const options = SECTIONS.filter( ( item ) => ! ( attributes.combined && item.value === 'courses' ) );
		const ordered = selected.concat( options.map( ( item ) => item.value ).filter( ( id ) => selected.indexOf( id ) < 0 ) );
		const labelFor = ( id ) => ( SECTIONS.find( ( item ) => item.value === id ) || {} ).label || id;
		const save = ( list ) => setAttributes( { sections: list.join( ',' ) } );
		const move = ( id, step ) => {
			const list = selected.slice();
			const from = list.indexOf( id );
			const to = from + step;
			if ( from < 0 || to < 0 || to >= list.length ) {
				return;
			}
			list.splice( from, 1 );
			list.splice( to, 0, id );
			save( list );
		};

		return el(
			'fieldset',
			{ className: 'junocal-booking-sections' },
			el( 'legend', null, __( 'Sections', 'junocal-booking' ) ),
			ordered.map( ( id ) => {
				const on = selected.indexOf( id ) >= 0;
				const position = selected.indexOf( id );
				return el(
					'div',
					{ key: id, className: 'junocal-booking-sections__row' },
					el( CheckboxControl, {
						__nextHasNoMarginBottom: true,
						label: labelFor( id ),
						checked: on,
						disabled: on && selected.length === 1,
						onChange: ( checked ) => save( checked ? selected.concat( id ) : selected.filter( ( item ) => item !== id ) ),
					} ),
					on &&
						el(
							'span',
							{ className: 'junocal-booking-sections__move' },
							el( Button, {
								icon: 'arrow-up-alt2',
								size: 'small',
								/* translators: %s: a booking page tab, such as Classes. */
								label: sprintf( __( 'Move %s up', 'junocal-booking' ), labelFor( id ) ),
								disabled: position === 0,
								onClick: () => move( id, -1 ),
							} ),
							el( Button, {
								icon: 'arrow-down-alt2',
								size: 'small',
								/* translators: %s: a booking page tab, such as Classes. */
								label: sprintf( __( 'Move %s down', 'junocal-booking' ), labelFor( id ) ),
								disabled: position === selected.length - 1,
								onClick: () => move( id, 1 ),
							} )
						)
				);
			} ),
			el( SelectControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: __( 'Starting page', 'junocal-booking' ),
				value: selected.indexOf( attributes.start ) >= 0 ? attributes.start : selected[ 0 ],
				options: selected.map( ( id ) => ( { value: id, label: labelFor( id ) } ) ),
				onChange: ( value ) => setAttributes( { start: value } ),
			} )
		);
	}

	function Edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps();
		const palette = usePalette();
		const own = attributes.studio.trim();
		const studio = own ? parseStudio( own ) : data.defaultStudio || '';
		const view = VIEWS.find( ( item ) => item.value === attributes.view ) || VIEWS[ 0 ];
		const fullPage = attributes.view === 'booking' || attributes.view === 'appointments';
		const field = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

		let missing = '';
		if ( ! studio ) {
			missing = own
				? __( 'This isn’t a Junocal booking link. Use a link like https://junocal.com/your-page.', 'junocal-booking' )
				: __( 'Add your Junocal booking link in the block settings, or set a default under Settings → Junocal Booking.', 'junocal-booking' );
		}

		const backgroundMode = attributes.background === 'transparent' ? 'transparent' : hexColor( attributes.background ) ? 'custom' : 'default';
		const accentMode = hexColor( attributes.accent ) ? 'custom' : 'brand';

		const controls = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Booking widget', 'junocal-booking' ) },
				el( TextControl, Object.assign( {}, field, {
					label: __( 'Booking page link', 'junocal-booking' ),
					value: attributes.studio,
					placeholder: data.defaultStudio ? ORIGIN + '/' + data.defaultStudio : 'https://junocal.com/your-page',
					help: own && ! studio
						? __( 'This isn’t a Junocal booking link.', 'junocal-booking' )
						: data.defaultStudio
							? __( 'Leave empty to use your default booking link.', 'junocal-booking' )
							: __( 'The link to your Junocal booking page.', 'junocal-booking' ),
					onChange: ( value ) => setAttributes( { studio: value } ),
				} ) ),
				el( SelectControl, Object.assign( {}, field, {
					label: __( 'What to show', 'junocal-booking' ),
					value: attributes.view,
					options: VIEWS,
					onChange: ( value ) => setAttributes( { view: value } ),
				} ) ),
				attributes.view === 'schedule' &&
					el( SelectControl, Object.assign( {}, field, {
						label: __( 'Schedule type', 'junocal-booking' ),
						value: attributes.display || 'book',
						options: [
							{ value: 'book', label: __( 'With booking', 'junocal-booking' ) },
							{ value: 'timetable', label: __( 'Timetable only', 'junocal-booking' ) },
						],
						help: timetableOnly( attributes ) ? __( 'Booking and waitlist buttons are hidden on this widget only.', 'junocal-booking' ) : undefined,
						onChange: ( value ) => setAttributes( { display: value } ),
					} ) ),
				attributes.view === 'schedule' &&
					el( RangeControl, Object.assign( {}, field, {
						label: __( 'Days of classes', 'junocal-booking' ),
						min: 1,
						max: 30,
						value: attributes.days,
						onChange: ( value ) => setAttributes( { days: value || 7 } ),
					} ) ),
				! timetableOnly( attributes ) && el( SelectControl, Object.assign( {}, field, {
					label: __( 'When clients book', 'junocal-booking' ),
					value: attributes.navigation,
					options: [
						{ value: 'new-tab', label: __( 'Open checkout in a new tab', 'junocal-booking' ) },
						{ value: 'same-tab', label: __( 'Continue in the same tab', 'junocal-booking' ) },
					],
					help: __( 'Clients browse your offerings here. Registration and payment open on your secure booking page.', 'junocal-booking' ),
					onChange: ( value ) => setAttributes( { navigation: value } ),
				} ) ),
				data.settingsUrl &&
					el( ExternalLink, { href: data.settingsUrl }, __( 'Junocal Booking settings', 'junocal-booking' ) )
			),
			attributes.view === 'booking' &&
				el(
					PanelBody,
					{ title: __( 'Booking page tabs', 'junocal-booking' ), initialOpen: false },
					el( SelectControl, Object.assign( {}, field, {
						label: __( 'Page navigation', 'junocal-booking' ),
						value: attributes.pageLayout,
						options: [
							{ value: 'follow', label: __( 'Follow booking page layout', 'junocal-booking' ) },
							{ value: 'custom', label: __( 'Customise this embed', 'junocal-booking' ) },
						],
						help: attributes.pageLayout === 'custom'
							? __( 'These tabs apply only to this block. Names follow your booking page.', 'junocal-booking' )
							: __( 'Uses the tabs, names and order from your booking page layout in Junocal.', 'junocal-booking' ),
						onChange: ( value ) => setAttributes( { pageLayout: value } ),
					} ) ),
					attributes.pageLayout === 'custom' &&
						el( SelectControl, Object.assign( {}, field, {
							label: __( 'Schedule layout', 'junocal-booking' ),
							value: attributes.combined ? 'combined' : 'separate',
							options: [
								{ value: 'combined', label: __( 'Classes and courses together', 'junocal-booking' ) },
								{ value: 'separate', label: __( 'Separate classes and courses', 'junocal-booking' ) },
							],
							onChange: ( value ) => setAttributes( { combined: value === 'combined' } ),
						} ) ),
					attributes.pageLayout === 'custom' && el( SectionsControl, { attributes, setAttributes } )
				),
			el(
				PanelBody,
				{ title: __( 'Appearance', 'junocal-booking' ), initialOpen: false },
				el( 'p', { className: 'components-base-control__help junocal-booking-appearance-help' }, __( 'Anything left on Default follows your Junocal booking page theme, if you have chosen one.', 'junocal-booking' ) ),
				el( SelectControl, Object.assign( {}, field, {
					label: __( 'Theme', 'junocal-booking' ),
					value: attributes.theme,
					options: [
						{ value: 'light', label: __( 'Light', 'junocal-booking' ) },
						{ value: 'dark', label: __( 'Dark', 'junocal-booking' ) },
					],
					onChange: ( value ) => setAttributes( { theme: value } ),
				} ) ),
				el( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: __( 'Show studio name', 'junocal-booking' ),
					checked: attributes.showName,
					onChange: ( value ) => setAttributes( { showName: value } ),
				} ),
				! fullPage &&
					el( SelectControl, Object.assign( {}, field, {
						label: __( 'Layout', 'junocal-booking' ),
						value: attributes.layout,
						options: [
							{ value: 'list', label: __( 'List', 'junocal-booking' ) },
							{ value: 'cards', label: __( 'Cards', 'junocal-booking' ) },
						],
						onChange: ( value ) => setAttributes( { layout: value } ),
					} ) ),
				! fullPage &&
					el( SelectControl, Object.assign( {}, field, {
						label: __( 'Spacing', 'junocal-booking' ),
						value: attributes.density,
						options: [
							{ value: 'comfortable', label: __( 'Comfortable', 'junocal-booking' ) },
							{ value: 'compact', label: __( 'Compact', 'junocal-booking' ) },
						],
						onChange: ( value ) => setAttributes( { density: value } ),
					} ) ),
				el( SelectControl, Object.assign( {}, field, {
					label: __( 'Corners', 'junocal-booking' ),
					value: attributes.radius,
					options: [
						{ value: 'soft', label: __( 'Default', 'junocal-booking' ) },
						{ value: 'square', label: __( 'Square', 'junocal-booking' ) },
						{ value: 'round', label: __( 'Rounded', 'junocal-booking' ) },
					],
					onChange: ( value ) => setAttributes( { radius: value } ),
				} ) ),
				el( SelectControl, Object.assign( {}, field, {
					label: __( 'Font style', 'junocal-booking' ),
					value: attributes.font,
					options: [
						{ value: 'sans', label: __( 'Default', 'junocal-booking' ) },
						{ value: 'serif', label: __( 'Serif', 'junocal-booking' ) },
					],
					onChange: ( value ) => setAttributes( { font: value } ),
				} ) ),
				el( ColorChoice, {
					label: __( 'Background', 'junocal-booking' ),
					mode: backgroundMode,
					modes: [
						{ value: 'default', label: __( 'Default', 'junocal-booking' ) },
						{ value: 'transparent', label: __( 'Transparent', 'junocal-booking' ) },
						{ value: 'custom', label: __( 'Custom colour', 'junocal-booking' ) },
					],
					color: hexColor( attributes.background ),
					palette,
					onMode: ( value ) => setAttributes( { background: value === 'transparent' ? 'transparent' : value === 'custom' ? hexColor( attributes.background ) || '#ffffff' : '' } ),
					onColor: ( value ) => setAttributes( { background: value || '#ffffff' } ),
				} ),
				! timetableOnly( attributes ) && el( ColorChoice, {
					label: __( 'Button colour', 'junocal-booking' ),
					mode: accentMode,
					modes: [
						{ value: 'brand', label: __( 'Studio brand colour', 'junocal-booking' ) },
						{ value: 'custom', label: __( 'Custom colour', 'junocal-booking' ) },
					],
					color: hexColor( attributes.accent ),
					palette,
					onMode: ( value ) => setAttributes( { accent: value === 'custom' ? hexColor( attributes.accent ) || '#151719' : '' } ),
					onColor: ( value ) => setAttributes( { accent: value || '#151719' } ),
				} )
			)
		);

		const body = studio
			? el(
				Fragment,
				null,
				el(
					'div',
					{ className: 'junocal-booking-preview__bar' },
					data.wordmark
						? el( 'img', { className: 'junocal-booking-preview__wordmark', src: data.wordmark, alt: 'Junocal', width: 76, height: 23 } )
						: el( 'strong', null, 'Junocal' ),
					/* translators: %s: what the widget shows, such as Schedule. */
					el( 'span', null, sprintf( __( '%s · preview', 'junocal-booking' ), view.label ) ),
					el( ExternalLink, { href: ORIGIN + '/' + studio }, 'junocal.com/' + studio )
				),
				el( Preview, {
					src: previewUrl( studio, attributes ),
					/* translators: %s: what the widget shows, such as Schedule. */
					label: sprintf( __( 'Junocal booking preview: %s', 'junocal-booking' ), view.label ),
				} )
			)
			: el( Notice, { status: 'warning', isDismissible: false }, missing );

		return el(
			Fragment,
			null,
			controls,
			el( 'div', blockProps, el( 'div', { className: 'junocal-booking-editor' }, body ) )
		);
	}

	registerBlockType( 'junocal/booking', {
		edit: Edit,
		save: () => null,
	} );

	// Separate inserter entries, so searching for "schedule" or "class packs"
	// finds the right widget straight away.
	[
		{ name: 'schedule', title: __( 'Junocal Schedule', 'junocal-booking' ), description: __( 'Show your upcoming classes with or without booking buttons.', 'junocal-booking' ), keywords: [ 'timetable', 'classes' ] },
		{ name: 'courses', title: __( 'Junocal Courses', 'junocal-booking' ), description: __( 'Your term courses and workshops.', 'junocal-booking' ), keywords: [ 'term', 'workshop' ] },
		{ name: 'packs', title: __( 'Junocal Class Packs', 'junocal-booking' ), description: __( 'Class packs clients can buy online.', 'junocal-booking' ), keywords: [ 'credits', 'pass' ] },
		{ name: 'memberships', title: __( 'Junocal Memberships', 'junocal-booking' ), description: __( 'Memberships clients can join online.', 'junocal-booking' ), keywords: [ 'subscription', 'unlimited' ] },
		{ name: 'appointments', title: __( 'Junocal Appointments', 'junocal-booking' ), description: __( 'Private sessions and lessons clients book by time.', 'junocal-booking' ), keywords: [ 'private', 'lessons' ] },
		{ name: 'enquiry', title: __( 'Junocal Lead Form', 'junocal-booking' ), description: __( 'A form that adds enquiries to Junocal.', 'junocal-booking' ), keywords: [ 'enquiry', 'contact' ] },
	].forEach( ( variation ) => {
		registerBlockVariation( 'junocal/booking', {
			name: variation.name,
			title: variation.title,
			description: variation.description,
			keywords: variation.keywords.concat( [ 'junocal', 'booking' ] ),
			attributes: { view: variation.name },
			scope: [ 'inserter' ],
			isActive: ( blockAttributes ) => blockAttributes.view === variation.name,
		} );
	} );
}( window.wp ) );
