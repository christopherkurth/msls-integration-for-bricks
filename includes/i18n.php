<?php
/**
 * Loads the text domain msls-integration-for-bricks.
 *
 * The translation files live in languages/ as <domain>-<locale>.mo (plus the
 * .l10n.php that WordPress prefers automatically). The domain is loaded with
 * load_textdomain() and an explicit path, so it works the same as a plugin and
 * as a copy bundled inside a theme.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the text domain msls-integration-for-bricks.
 *
 * Also runs on change_locale: just-in-time loading does not reload domains
 * that were loaded with an explicit path.
 *
 * @since 1.0.0
 *
 * @param string $locale Optional. Locale to load. Default determine_locale().
 * @return void
 */
function hejchris_msls_load_textdomain( $locale = '' ): void {
	$locale = is_string( $locale ) && '' !== $locale ? $locale : determine_locale();

	unload_textdomain( 'msls-integration-for-bricks', true );
	load_textdomain( 'msls-integration-for-bricks', HEJCHRIS_MSLS_DIR . '/languages/msls-integration-for-bricks-' . $locale . '.mo', $locale );
}
add_action( 'after_setup_theme', 'hejchris_msls_load_textdomain' );
add_action( 'change_locale', 'hejchris_msls_load_textdomain' );
