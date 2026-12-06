<?php
/**
 * Flag sets: built-in sets, default per MSLS group and resolution of a flag.
 *
 * Order: setting of the element, default of the MSLS group, MSLS flags.
 *
 * @package msls-integration-for-bricks
 * @since   1.1.0
 */

use HejChris\HejBricks\Msls\Flag_Sets;

defined( 'ABSPATH' ) || exit;

// Network option with the defaults per MSLS group: group key => set, dark_mode.
const HEJCHRIS_MSLS_FLAG_OPTION = 'hejchris_msls_flag_defaults';

/**
 * Returns the URL of a file or folder of the integration.
 *
 * Derived from the path, so it works in the plugins folder and as a copy
 * bundled inside a theme.
 *
 * @since 1.1.0
 *
 * @param string $path Path relative to the folder of the integration.
 * @return string URL or an empty string if the folder is not below the content or plugins folder.
 */
function hejchris_msls_url( string $path ): string {
	$dir   = wp_normalize_path( HEJCHRIS_MSLS_DIR );
	$roots = array(
		array( WP_PLUGIN_DIR, WP_PLUGIN_URL ),
		array( WP_CONTENT_DIR, content_url() ),
	);

	foreach ( $roots as list( $root, $url ) ) {
		// __DIR__ is a real path, the constants may contain symlinks.
		foreach ( array( $root, (string) realpath( $root ) ) as $candidate ) {
			$candidate = trailingslashit( wp_normalize_path( $candidate ) );

			if ( '/' !== $candidate && str_starts_with( $dir, $candidate ) ) {
				return set_url_scheme( untrailingslashit( $url ) . '/' . substr( $dir, strlen( $candidate ) ) . '/' . ltrim( $path, '/' ) );
			}
		}
	}

	return '';
}

/**
 * Registers the built-in flag sets.
 *
 * @since 1.1.0
 *
 * @param mixed $sets Flag sets.
 * @return array<string, array<string, mixed>>
 */
function hejchris_msls_builtin_flag_sets( $sets ): array {
	$sets = is_array( $sets ) ? $sets : array();
	$path = HEJCHRIS_MSLS_DIR . '/assets/flags/';

	$sets['msls'] = array(
		'label'       => __( 'MSLS flags', 'msls-integration-for-bricks' ),
		'description' => __( 'MSLS flags · PNG · default', 'msls-integration-for-bricks' ),
	);

	$sets['flag-icons-4x3'] = array(
		'label'       => __( 'Flag Icons 4:3', 'msls-integration-for-bricks' ),
		'description' => __( 'Flag Icons · 4:3 · MIT', 'msls-integration-for-bricks' ),
		'path'        => $path . 'flag-icons/4x3',
		'url'         => hejchris_msls_url( 'assets/flags/flag-icons/4x3' ),
		'ratio'       => 4 / 3,
	);

	$sets['flag-icons-1x1'] = array(
		'label'           => __( 'Flag Icons 1:1', 'msls-integration-for-bricks' ),
		'description'     => __( 'Flag Icons · 1:1 · MIT', 'msls-integration-for-bricks' ),
		'path'            => $path . 'flag-icons/1x1',
		'url'             => hejchris_msls_url( 'assets/flags/flag-icons/1x1' ),
		'ratio'           => 1,
		'supports_circle' => true,
	);

	$sets['country-flags'] = array(
		'label'       => __( 'Country Flags', 'msls-integration-for-bricks' ),
		'description' => __( 'Country Flags · original proportions · public domain', 'msls-integration-for-bricks' ),
		'path'        => $path . 'country-flags',
		'url'         => hejchris_msls_url( 'assets/flags/country-flags' ),
		'ratio'       => 3 / 2,
		'manifest'    => $path . 'country-flags/manifest.json',
	);

	return $sets;
}
add_filter( 'hejchris_msls_flag_sets', 'hejchris_msls_builtin_flag_sets', 5 );

/**
 * Checks whether the current site is excluded in MSLS ("Exclude this blog from output").
 *
 * @since 1.1.0
 *
 * @return bool
 */
function hejchris_msls_is_excluded(): bool {
	$options = get_option( 'msls' );

	return is_array( $options ) && ! empty( $options['exclude_current_blog'] );
}

/**
 * Returns the group key for MSLS options: user_<ID> or default.
 *
 * Without a reference user, MSLS itself falls back to the first registered
 * user of the site. The groups deliberately do not: such sites share "default".
 *
 * @since 1.1.0
 *
 * @param mixed $options Value of the site option msls.
 * @return string
 */
function hejchris_msls_flag_group_key( $options ): string {
	$user_id = is_array( $options ) ? absint( $options['reference_user'] ?? 0 ) : 0;

	return $user_id ? 'user_' . $user_id : 'default';
}

/**
 * Returns the flag default of the current site.
 *
 * @since 1.1.0
 *
 * @return array{set: string, dark_mode: bool}
 */
function hejchris_msls_flag_default(): array {
	$fallback = array(
		'set'       => 'msls',
		'dark_mode' => false,
	);

	if ( hejchris_msls_is_excluded() ) {
		return $fallback;
	}

	$group  = hejchris_msls_flag_group_key( get_option( 'msls' ) );
	$stored = get_site_option( HEJCHRIS_MSLS_FLAG_OPTION, array() );
	$stored = is_array( $stored ) && is_array( $stored[ $group ] ?? null ) ? $stored[ $group ] : array();

	/**
	 * Filters the flag default of an MSLS group.
	 *
	 * Not applied on sites that are excluded in MSLS.
	 *
	 * @since 1.1.0
	 *
	 * @param array{set: string, dark_mode: bool} $flag_default Set key and dark mode adjustment.
	 * @param string                              $group        Group key: user_<ID> or default.
	 */
	$value = apply_filters( 'hejchris_msls_flag_default', array_merge( $fallback, $stored ), $group );
	$value = is_array( $value ) ? $value : array();
	$set   = is_string( $value['set'] ?? null ) ? $value['set'] : '';

	return array(
		'set'       => Flag_Sets::get( $set ) ? $set : 'msls',
		'dark_mode' => ! empty( $value['dark_mode'] ),
	);
}

/**
 * Resolves the flag set of an element.
 *
 * @since 1.1.0
 *
 * @param string $setting Setting of the element: set key, global or empty.
 * @return string Set key.
 */
function hejchris_msls_resolve_flag_set( string $setting ): string {
	if ( hejchris_msls_is_excluded() ) {
		return 'msls';
	}

	return Flag_Sets::get( $setting ) ? $setting : hejchris_msls_flag_default()['set'];
}

/**
 * Resolves a flag of a set with its own files.
 *
 * The country code comes from the file name of the MSLS flag, so the MSLS map
 * and the MSLS filters apply here as well.
 *
 * @since 1.1.0
 *
 * @param string $locale   WordPress locale.
 * @param string $set      Set key.
 * @param string $msls_url URL of the MSLS flag.
 * @return array{url: string, ratio: float}|null Null: use the MSLS flag.
 */
function hejchris_msls_resolve_flag( string $locale, string $set, string $msls_url ): ?array {
	if ( ! Flag_Sets::has_files( $set ) ) {
		return null;
	}

	$name       = pathinfo( (string) wp_parse_url( $msls_url, PHP_URL_PATH ), PATHINFO_FILENAME );
	$candidates = hejchris_msls_flag_candidates( $locale, $name );
	$code       = end( $candidates );

	foreach ( $candidates as $candidate ) {
		if ( Flag_Sets::flag( $set, $candidate ) ) {
			$code = $candidate;
			break;
		}
	}

	/**
	 * Filters the flag code of a locale.
	 *
	 * If the set has no file for the code, the MSLS flag is used.
	 *
	 * @since 1.1.0
	 *
	 * @param string $code   Flag code, e.g. de or es-ct.
	 * @param string $locale WordPress locale.
	 * @param string $set    Set key.
	 */
	$code = apply_filters( 'hejchris_msls_flag_code', $code, $locale, $set );

	return is_string( $code ) ? Flag_Sets::flag( $set, $code ) : null;
}
