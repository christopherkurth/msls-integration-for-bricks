<?php
/**
 * Plugin Name:       MSLS Integration for Bricks
 * Description:       Language switcher element and translation links in the Bricks page settings, based on the Multisite Language Switcher.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.3
 * Requires Plugins:  multisite-language-switcher
 * Tested up to:      7.1
 * Author:            Christopher Kurth
 * Author URI:        https://christopherkurth.com/?utm_source=wordpress&utm_medium=plugin&utm_campaign=msls-integration-for-bricks
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       msls-integration-for-bricks
 * Domain Path:       /languages
 * Update URI:        https://github.com/christopherkurth/msls-integration-for-bricks
 * GitHub Plugin URI: https://github.com/christopherkurth/msls-integration-for-bricks
 * Primary Branch:    main
 * Release Asset:     true
 *
 * Bootstrap: defines the constants and loads the files from includes/.
 * Works as a regular plugin and as a copy bundled inside a theme.
 *
 * This file must not declare functions or classes: PHP declares top-level
 * functions at compile time, even behind the early return below. If the plugin
 * and a bundled copy both exist, only the copy loaded first may declare anything.
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 * @since   1.1.0 Loads the flag sets.
 */

defined( 'ABSPATH' ) || exit;

// Double-load guard: a plugin loads before the theme, so the plugin copy wins.
if ( defined( 'HEJCHRIS_MSLS_LOADED' ) ) {
	return;
}

define( 'HEJCHRIS_MSLS_LOADED', true );
define( 'HEJCHRIS_MSLS_FILE', __FILE__ );
define( 'HEJCHRIS_MSLS_DIR', __DIR__ );
define( 'HEJCHRIS_MSLS_VERSION', (string) get_file_data( __FILE__, array( 'Version' => 'Version' ) )['Version'] );

require_once HEJCHRIS_MSLS_DIR . '/includes/dependencies.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/i18n.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/flag-codes.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/class-flag-sets.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/flags.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/flag-settings.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/bricks.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/page-settings.php';
require_once HEJCHRIS_MSLS_DIR . '/includes/git-updater.php';
