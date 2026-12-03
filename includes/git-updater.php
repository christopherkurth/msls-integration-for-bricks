<?php
/**
 * Compatibility with Git Updater.
 *
 * The plugin header sets an Update URI, so WordPress never takes updates from
 * wordpress.org. Git Updater, however, leaves a plugin to wordpress.org as soon
 * as a plugin with the same slug exists there – then no update would arrive at
 * all. The filter gu_override_dot_org keeps the updates with Git Updater.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 *
 * @link https://github.com/afragen/git-updater/issues/1205
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps updates of this plugin with Git Updater even if the slug exists on wordpress.org.
 *
 * Only applies if the file lives in the plugins folder (not as a copy in a theme).
 *
 * @since 1.0.0
 *
 * @param mixed $overrides Plugin basenames (folder/file.php) Git Updater handles itself.
 * @return mixed
 */
function hejchris_msls_git_updater_override( $overrides ) {
	if ( ! is_array( $overrides ) ) {
		return $overrides;
	}

	$file    = wp_normalize_path( HEJCHRIS_MSLS_FILE );
	$plugins = trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) );

	if ( str_starts_with( $file, $plugins ) ) {
		$overrides[] = plugin_basename( HEJCHRIS_MSLS_FILE );
	}

	return $overrides;
}
add_filter( 'gu_override_dot_org', 'hejchris_msls_git_updater_override' );
