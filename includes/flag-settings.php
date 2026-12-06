<?php
/**
 * Section "Flags" on the MSLS settings page: flag default of the MSLS group.
 *
 * The fields sit in the MSLS form, but are neither part of the array msls[…]
 * nor registered in the settings group msls. They have their own nonce and are
 * saved here as a network option, so MSLS never sees them.
 *
 * @package msls-integration-for-bricks
 * @since   1.1.0
 */

use HejChris\HejBricks\Msls\Flag_Sets;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the section to the MSLS settings page.
 *
 * @since 1.1.0
 *
 * @param string $page Slug of the settings page.
 * @return void
 */
function hejchris_msls_register_flag_section( $page ): void {
	if ( ! hejchris_msls_requirements_met() ) {
		return;
	}

	add_settings_section(
		'hejchris_msls_flags',
		__( 'Flags in Bricks', 'msls-integration-for-bricks' ),
		'hejchris_msls_render_flag_section',
		$page
	);

	if ( hejchris_msls_is_excluded() ) {
		return;
	}

	add_settings_field(
		'hejchris_msls_flag_set',
		__( 'Flag set', 'msls-integration-for-bricks' ),
		'hejchris_msls_render_flag_set_field',
		$page,
		'hejchris_msls_flags',
		array( 'label_for' => 'hejchris_msls_flag_set' )
	);
	add_settings_field(
		'hejchris_msls_flag_dark_mode',
		__( 'Dark mode', 'msls-integration-for-bricks' ),
		'hejchris_msls_render_flag_dark_mode_field',
		$page,
		'hejchris_msls_flags'
	);
}
add_action( 'msls_admin_register', 'hejchris_msls_register_flag_section' );

/**
 * Counts the sites of a group: MSLS active and configured, not excluded.
 *
 * @since 1.1.0
 *
 * @param string $group Group key.
 * @return int
 */
function hejchris_msls_count_group_sites( string $group ): int {
	$count = 0;
	$sites = get_sites(
		array(
			'fields'     => 'ids',
			'number'     => 0,
			'network_id' => get_current_network_id(),
			'archived'   => 0,
			'deleted'    => 0,
			'spam'       => 0,
		)
	);

	foreach ( $sites as $site_id ) {
		$options = get_blog_option( $site_id, 'msls' );

		if ( is_array( $options )
			&& empty( $options['exclude_current_blog'] )
			&& hejchris_msls_flag_group_key( $options ) === $group
			&& msls_blog_collection()->is_plugin_active( $site_id )
		) {
			++$count;
		}
	}

	return $count;
}

/**
 * Returns the stored values of the group of the current site (without the filter).
 *
 * @since 1.1.0
 *
 * @return array{set: string, dark_mode: bool}
 */
function hejchris_msls_stored_flag_default(): array {
	$group  = hejchris_msls_flag_group_key( get_option( 'msls' ) );
	$stored = get_site_option( HEJCHRIS_MSLS_FLAG_OPTION, array() );
	$set    = is_array( $stored ) ? (string) ( $stored[ $group ]['set'] ?? 'msls' ) : 'msls';

	return array(
		'set'       => Flag_Sets::get( $set ) ? $set : 'msls',
		'dark_mode' => is_array( $stored ) && ! empty( $stored[ $group ]['dark_mode'] ),
	);
}

/**
 * Outputs the introduction of the section: group, number of sites, nonce.
 *
 * @since 1.1.0
 *
 * @return void
 */
function hejchris_msls_render_flag_section(): void {
	if ( hejchris_msls_is_excluded() ) {
		echo '<p>' . esc_html__( 'This site is excluded in MSLS and always uses the MSLS flags.', 'msls-integration-for-bricks' ) . '</p>';
		return;
	}

	$options = get_option( 'msls' );
	$group   = hejchris_msls_flag_group_key( $options );
	$count   = hejchris_msls_count_group_sites( $group );

	echo '<p>' . esc_html__( 'Default for the element "Language Switcher (MSLS)". Every element can override it.', 'msls-integration-for-bricks' ) . '</p><p><strong>';

	if ( 'default' === $group ) {
		echo esc_html(
			sprintf(
				/* translators: %d: Number of sites. */
				_n( 'Applies to all sites without a reference user (%d site).', 'Applies to all sites without a reference user (%d sites).', $count, 'msls-integration-for-bricks' ),
				$count
			)
		);
	} else {
		$user_id = absint( $options['reference_user'] );
		$user    = get_userdata( $user_id );

		echo esc_html(
			sprintf(
				/* translators: 1: Name of the reference user. 2: Number of sites. */
				_n( 'Applies to all sites with reference user %1$s (%2$d site).', 'Applies to all sites with reference user %1$s (%2$d sites).', $count, 'msls-integration-for-bricks' ),
				$user ? $user->user_nicename : '#' . $user_id,
				$count
			)
		);
	}

	echo '</strong></p>';

	if ( ! current_user_can( 'manage_network_options' ) ) {
		echo '<p>' . esc_html__( 'Only network administrators can change these settings.', 'msls-integration-for-bricks' ) . '</p>';
		return;
	}

	wp_nonce_field( 'hejchris_msls_flags', 'hejchris_msls_flags_nonce', false );
	echo '<input type="hidden" name="hejchris_msls_flags[group]" value="' . esc_attr( $group ) . '">';

	if ( has_filter( 'hejchris_msls_flag_default' ) ) {
		echo '<p>' . esc_html__( 'The filter hejchris_msls_flag_default is in use and can override these settings.', 'msls-integration-for-bricks' ) . '</p>';
	}
}

/**
 * Outputs the select for the flag set.
 *
 * @since 1.1.0
 *
 * @return void
 */
function hejchris_msls_render_flag_set_field(): void {
	$current = hejchris_msls_stored_flag_default()['set'];

	echo '<select id="hejchris_msls_flag_set" name="hejchris_msls_flags[set]"' . disabled( current_user_can( 'manage_network_options' ), false, false ) . '>';

	foreach ( Flag_Sets::all() as $key => $set ) {
		echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( '' !== $set['description'] ? $set['description'] : $set['label'] ) . '</option>';
	}

	echo '</select>';
}

/**
 * Outputs the checkbox for the dark mode adjustment.
 *
 * @since 1.1.0
 *
 * @return void
 */
function hejchris_msls_render_flag_dark_mode_field(): void {
	echo '<label><input type="checkbox" name="hejchris_msls_flags[dark_mode]" value="1"'
		. checked( hejchris_msls_stored_flag_default()['dark_mode'], true, false )
		. disabled( current_user_can( 'manage_network_options' ), false, false ) . '> '
		. esc_html__( 'Adjust SVG flags in dark mode (slightly darker, more contrast)', 'msls-integration-for-bricks' ) . '</label>';
}

/**
 * Saves the flag default when the MSLS settings form is submitted.
 *
 * Runs in options.php before WordPress saves the option msls. If the reference
 * user changes in the same request, the values still go to the group shown.
 *
 * @since 1.1.0
 *
 * @return void
 */
function hejchris_msls_save_flag_default(): void {
	global $pagenow;

	if ( 'options.php' !== $pagenow || ! isset( $_POST['hejchris_msls_flags'], $_POST['hejchris_msls_flags_nonce'] ) ) {
		return;
	}

	check_admin_referer( 'hejchris_msls_flags', 'hejchris_msls_flags_nonce' );

	if ( ! current_user_can( 'manage_network_options' ) || ! hejchris_msls_requirements_met() || hejchris_msls_is_excluded() ) {
		return;
	}

	$input = map_deep( wp_unslash( (array) $_POST['hejchris_msls_flags'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- map_deep() sanitizes every value.
	$group = hejchris_msls_flag_group_key( get_option( 'msls' ) );
	$set   = is_string( $input['set'] ?? null ) ? $input['set'] : '';

	// The reference user was changed elsewhere after the form was opened, or the set is unknown.
	if ( ( $input['group'] ?? '' ) !== $group || ! Flag_Sets::get( $set ) ) {
		add_settings_error( 'hejchris_msls_flags', 'hejchris_msls_flags', __( 'The flag settings were not saved: the reference user or the flag sets have changed. Please try again.', 'msls-integration-for-bricks' ) );
		return;
	}

	$stored = get_site_option( HEJCHRIS_MSLS_FLAG_OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();

	$stored[ $group ] = array(
		'set'       => $set,
		'dark_mode' => ! empty( $input['dark_mode'] ),
	);

	update_site_option( HEJCHRIS_MSLS_FLAG_OPTION, $stored );
}
add_action( 'admin_init', 'hejchris_msls_save_flag_default' );
