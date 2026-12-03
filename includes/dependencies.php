<?php
/**
 * Runtime check of the dependencies Bricks and Multisite Language Switcher.
 *
 * Runs per site: Bricks must be the active or parent theme, MSLS must be
 * active on the current site, both in the minimum version. If something is
 * missing, the integration stays silent and users who may activate plugins
 * see an admin notice.
 *
 * In a theme, this file is loaded before the parent theme Bricks, so the
 * check is only meaningful once after_setup_theme has fired.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/*
 * Minimum versions.
 * Bricks 2.0: CSS cascade layers (@layer bricks.reset) used by the base CSS.
 * MSLS 3.0: namespaced classes (lloc\Msls\Admin\Main, Blog\Collection, …).
 */
const HEJCHRIS_MSLS_MIN_BRICKS = '2.0';
const HEJCHRIS_MSLS_MIN_MSLS   = '3.0';

/**
 * Returns the messages for all missing or outdated dependencies.
 *
 * Before after_setup_theme, Bricks may not be loaded yet: the dependencies
 * then count as missing and the result is not cached.
 *
 * @since 1.0.0
 *
 * @return array<int, string> Translated messages, empty if everything is in place.
 */
function hejchris_msls_missing_requirements(): array {
	static $missing = null;

	if ( null !== $missing ) {
		return $missing;
	}

	// Not translated on purpose: too early for translations, and never shown (notices run later).
	if ( ! did_action( 'after_setup_theme' ) ) {
		return array( 'Dependencies cannot be checked before after_setup_theme.' );
	}

	$missing = array();

	if ( 'bricks' !== get_template() || ! defined( 'BRICKS_VERSION' ) ) {
		$missing[] = sprintf(
			/* translators: %s: Minimum Bricks version. */
			__( 'Bricks (version %s or higher) must be the active theme or the parent theme.', 'msls-integration-for-bricks' ),
			HEJCHRIS_MSLS_MIN_BRICKS
		);
	} elseif ( version_compare( (string) BRICKS_VERSION, HEJCHRIS_MSLS_MIN_BRICKS, '<' ) ) {
		$missing[] = sprintf(
			/* translators: 1: Minimum Bricks version. 2: Installed Bricks version. */
			__( 'Bricks %1$s or higher is required, version %2$s is installed.', 'msls-integration-for-bricks' ),
			HEJCHRIS_MSLS_MIN_BRICKS,
			(string) BRICKS_VERSION
		);
	}

	if ( ! defined( 'MSLS_PLUGIN_VERSION' ) || ! function_exists( 'msls_blog_collection' ) ) {
		$missing[] = sprintf(
			/* translators: %s: Minimum MSLS version. */
			__( 'Multisite Language Switcher (version %s or higher) must be active on this site.', 'msls-integration-for-bricks' ),
			HEJCHRIS_MSLS_MIN_MSLS
		);
	} elseif ( version_compare( (string) MSLS_PLUGIN_VERSION, HEJCHRIS_MSLS_MIN_MSLS, '<' ) ) {
		$missing[] = sprintf(
			/* translators: 1: Minimum MSLS version. 2: Installed MSLS version. */
			__( 'Multisite Language Switcher %1$s or higher is required, version %2$s is installed.', 'msls-integration-for-bricks' ),
			HEJCHRIS_MSLS_MIN_MSLS,
			(string) MSLS_PLUGIN_VERSION
		);
	}

	return $missing;
}

/**
 * Checks whether all dependencies are in place.
 *
 * @since 1.0.0
 *
 * @return bool
 */
function hejchris_msls_requirements_met(): bool {
	return array() === hejchris_msls_missing_requirements();
}

/**
 * Shows an admin notice if dependencies are missing.
 *
 * Only for users who may activate plugins, on the dashboard of the affected site.
 *
 * @since 1.0.0
 *
 * @return void
 */
function hejchris_msls_dependency_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$missing = hejchris_msls_missing_requirements();

	if ( ! $missing ) {
		return;
	}

	echo '<div class="notice notice-warning"><p><strong>';
	echo esc_html(
		sprintf(
			/* translators: %s: Plugin name. */
			__( '%s is inactive on this site.', 'msls-integration-for-bricks' ),
			'MSLS Integration for Bricks'
		)
	);
	echo '</strong></p><ul>';

	foreach ( $missing as $message ) {
		echo '<li>' . esc_html( $message ) . '</li>';
	}

	echo '</ul></div>';
}
add_action( 'admin_notices', 'hejchris_msls_dependency_notice' );
