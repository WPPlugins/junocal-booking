<?php
/**
 * Settings → Junocal Booking: the default studio link and the opt-in credit.
 *
 * @package JunocalBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'junocal_booking_register_settings' );
add_action( 'admin_menu', 'junocal_booking_add_settings_page' );
add_filter( 'plugin_action_links_' . plugin_basename( JUNOCAL_BOOKING_FILE ), 'junocal_booking_action_links' );

/**
 * Returns the saved settings with defaults. The credit is off unless the site owner turned it on.
 *
 * @return array{studio: string, credit: bool}
 */
function junocal_booking_get_settings() {
	$saved = get_option( 'junocal_booking_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();

	return array(
		'studio' => isset( $saved['studio'] ) ? junocal_booking_parse_studio( $saved['studio'] ) : '',
		'credit' => ! empty( $saved['credit'] ),
	);
}

/**
 * Registers the option and its fields with the Settings API, which checks the
 * nonce and the manage_options capability when the form is saved.
 */
function junocal_booking_register_settings() {
	register_setting(
		'junocal_booking',
		'junocal_booking_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'junocal_booking_sanitize_settings',
			'default'           => array(
				'studio' => '',
				'credit' => false,
			),
		)
	);

	add_settings_section( 'junocal_booking_main', '', '__return_false', 'junocal-booking' );

	add_settings_field(
		'junocal_booking_studio',
		__( 'Booking page link', 'junocal-booking' ),
		'junocal_booking_studio_field',
		'junocal-booking',
		'junocal_booking_main',
		array( 'label_for' => 'junocal-booking-studio' )
	);

	add_settings_field(
		'junocal_booking_credit',
		__( 'Credit link', 'junocal-booking' ),
		'junocal_booking_credit_field',
		'junocal-booking',
		'junocal_booking_main'
	);
}

/**
 * Keeps only a valid studio slug and the credit choice.
 *
 * @param mixed $input Submitted values.
 * @return array{studio: string, credit: bool}
 */
function junocal_booking_sanitize_settings( $input ) {
	$input   = is_array( $input ) ? $input : array();
	$current = junocal_booking_get_settings();
	$entered = isset( $input['studio'] ) && is_string( $input['studio'] ) ? trim( $input['studio'] ) : '';
	$studio  = junocal_booking_parse_studio( $entered );

	if ( '' !== $entered && '' === $studio ) {
		$studio = $current['studio'];
		// WordPress runs this callback twice when the option is first created.
		$codes = wp_list_pluck( get_settings_errors( 'junocal_booking_settings' ), 'code' );
		if ( ! in_array( 'junocal_booking_studio', $codes, true ) ) {
			add_settings_error(
				'junocal_booking_settings',
				'junocal_booking_studio',
				__( 'That isn’t a Junocal booking link. Use the link to your booking page, like https://junocal.com/your-page.', 'junocal-booking' )
			);
		}
	}

	return array(
		'studio' => $studio,
		'credit' => ! empty( $input['credit'] ),
	);
}

/**
 * Adds Settings → Junocal Booking.
 */
function junocal_booking_add_settings_page() {
	add_options_page(
		__( 'Junocal Booking', 'junocal-booking' ),
		__( 'Junocal Booking', 'junocal-booking' ),
		'manage_options',
		'junocal-booking',
		'junocal_booking_render_settings_page'
	);
}

/**
 * Adds a Settings link to the plugin's row on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function junocal_booking_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'options-general.php?page=junocal-booking' ) ),
			esc_html__( 'Settings', 'junocal-booking' )
		)
	);

	return $links;
}

/**
 * Prints the studio link field.
 */
function junocal_booking_studio_field() {
	$studio = junocal_booking_get_settings()['studio'];
	$link   = '' === $studio ? '' : JUNOCAL_BOOKING_ORIGIN . '/' . $studio;
	?>
	<input type="text" class="regular-text code" id="junocal-booking-studio" name="junocal_booking_settings[studio]" value="<?php echo esc_attr( $link ); ?>" placeholder="https://junocal.com/your-page" aria-describedby="junocal-booking-studio-description" />
	<p class="description" id="junocal-booking-studio-description">
		<?php esc_html_e( 'The link to your Junocal booking page. Every block and shortcode uses it unless it sets its own.', 'junocal-booking' ); ?>
	</p>
	<?php if ( '' !== $link ) : ?>
		<p>
			<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Open your booking page', 'junocal-booking' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'junocal-booking' ); ?></span>
			</a>
		</p>
	<?php endif; ?>
	<?php
}

/**
 * Prints the credit checkbox. It is unticked until the site owner ticks it.
 */
function junocal_booking_credit_field() {
	$credit = junocal_booking_get_settings()['credit'];
	?>
	<label for="junocal-booking-credit">
		<input type="checkbox" id="junocal-booking-credit" name="junocal_booking_settings[credit]" value="1" <?php checked( $credit ); ?> aria-describedby="junocal-booking-credit-description" />
		<?php esc_html_e( 'Show “Online booking by Junocal” under the booking widget', 'junocal-booking' ); ?>
	</label>
	<p class="description" id="junocal-booking-credit-description">
		<?php esc_html_e( 'Off unless you turn it on. Adds a small link to junocal.com below each widget. If you use Hide Junocal branding in Junocal, the link is left out.', 'junocal-booking' ); ?>
	</p>
	<?php
}

/**
 * Prints the settings page.
 */
function junocal_booking_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$views = junocal_booking_views();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p><?php esc_html_e( 'Show your Junocal booking page, schedule, courses, packs, memberships, appointments or lead form on any page.', 'junocal-booking' ); ?></p>

		<form action="options.php" method="post">
			<?php
			settings_fields( 'junocal_booking' );
			do_settings_sections( 'junocal-booking' );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'Add the widget to a page', 'junocal-booking' ); ?></h2>
		<p><?php esc_html_e( 'In the block editor, add the Junocal Booking block and choose what to show in its settings. In the classic editor or a widget area, use the shortcode:', 'junocal-booking' ); ?></p>
		<p><code>[junocal]</code> <code>[junocal view="schedule" days="14"]</code> <code>[junocal view="packs" layout="cards" accent="#1F5A43"]</code></p>
		<table class="widefat striped" style="max-width:52rem">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Shortcode option', 'junocal-booking' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Values', 'junocal-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><code>studio</code></td>
					<td><?php esc_html_e( 'A booking link, like https://junocal.com/your-page. Leave it out to use the link above.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>view</code></td>
					<td>
						<?php
						$view_values = array();
						foreach ( $views as $value => $label ) {
							/* translators: 1: a view value such as "schedule", 2: what it shows, such as "Schedule". */
							$view_values[] = sprintf( __( '%1$s (%2$s)', 'junocal-booking' ), $value, $label );
						}
						echo esc_html( implode( ', ', $view_values ) );
						?>
					</td>
				</tr>
				<tr>
					<td><code>days</code></td>
					<td><?php esc_html_e( 'For the schedule: how many days of classes to show, from 1 to 30. The default is 7.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>theme</code></td>
					<td><?php esc_html_e( 'light (default) or dark.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>navigation</code></td>
					<td><?php esc_html_e( 'new-tab (default) opens checkout in a new tab. same-tab continues in the same tab.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>header</code></td>
					<td><?php esc_html_e( 'hide (default) or show, to show your studio name above the widget.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>layout</code>, <code>density</code></td>
					<td><?php esc_html_e( 'For a single section, not the full booking page: list (default) or cards, and comfortable (default) or compact.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>radius</code>, <code>font</code></td>
					<td><?php esc_html_e( 'Corners: square or round. Font: serif. Leave them out to follow your booking page theme, or soft corners and a sans serif font without one.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>accent</code>, <code>background</code></td>
					<td><?php esc_html_e( 'A button colour and a background colour as hex, like #1F5A43. The background can also be transparent. Leave them out to follow your booking page theme or studio colours.', 'junocal-booking' ); ?></td>
				</tr>
				<tr>
					<td><code>sections</code>, <code>start</code>, <code>catalog</code></td>
					<td>
						<?php
						/* translators: %s: the list of booking page tab values. */
						echo esc_html( sprintf( __( 'For the full booking page: which tabs to show, in order, from %s; which one opens first; and catalog="unified" to show classes and courses together. Leave them out to follow your booking page layout.', 'junocal-booking' ), implode( ', ', array_keys( junocal_booking_sections() ) ) ) );
						?>
					</td>
				</tr>
			</tbody>
		</table>

		<p><?php esc_html_e( 'Using a speed plugin that delays JavaScript until visitors scroll or tap? Add junocal.com/widget.js to its exclusions so the widget shows straight away.', 'junocal-booking' ); ?></p>

		<p>
			<?php esc_html_e( 'New to Junocal?', 'junocal-booking' ); ?>
			<a href="https://junocal.com/signup?utm_source=wordpress_plugin&amp;utm_medium=plugin" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Try Studio free for 14 days', 'junocal-booking' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'junocal-booking' ); ?></span>
			</a>
		</p>

		<?php // The same words for every site, with no tracking, offer or star rating (WordPress.org guidelines 7, 9 and 11). ?>
		<p>
			<?php esc_html_e( 'Reviews help other studio owners choose a booking plugin.', 'junocal-booking' ); ?>
			<a href="https://wordpress.org/support/plugin/junocal-booking/reviews/#new-post" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Leave a review on WordPress.org', 'junocal-booking' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'junocal-booking' ); ?></span>
			</a>
		</p>
	</div>
	<?php
}
