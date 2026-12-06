<?php
/**
 * Bricks integration: element category, element registration and base CSS.
 *
 * All Bricks hooks (bricks/...) of the integration belong in this file.
 * Every callback first checks the dependencies (Bricks and MSLS).
 *
 * @package msls-integration-for-bricks
 * @since   1.0.0
 * @since   1.1.0 Loads the CSS of the SVG flags where needed.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets the display name of the element category in the builder.
 *
 * HejBricks is a brand name and is not translated.
 *
 * @since 1.0.0
 *
 * @param array<string, string> $i18n Builder strings.
 * @return array<string, string>
 */
function hejchris_msls_bricks_category_label( array $i18n ): array {
	if ( ! hejchris_msls_requirements_met() ) {
		return $i18n;
	}

	$i18n['hejbricks'] = 'HejBricks';

	return $i18n;
}
add_filter( 'bricks/builder/i18n', 'hejchris_msls_bricks_category_label' );

/**
 * Registers the Bricks elements of the integration.
 *
 * @since 1.0.0
 *
 * @return void
 */
function hejchris_msls_register_elements(): void {
	if ( ! hejchris_msls_requirements_met() || ! class_exists( '\Bricks\Elements' ) ) {
		return;
	}

	\Bricks\Elements::register_element(
		HEJCHRIS_MSLS_DIR . '/includes/class-language-switcher.php',
		'hejchris-msls-language-switcher',
		'HejChris\HejBricks\Msls\Elements\Language_Switcher'
	);
}
add_action( 'init', 'hejchris_msls_register_elements', 11 );

/**
 * Loads the base CSS of the language switcher in the head (frontend and builder canvas).
 *
 * Prevents a briefly unstyled list and layout shift in the header.
 *
 * @since 1.0.0
 *
 * @return void
 */
function hejchris_msls_enqueue_base_css(): void {
	if ( ! hejchris_msls_requirements_met() || ! function_exists( 'bricks_is_builder_main' ) || bricks_is_builder_main() ) {
		return;
	}

	if ( ! class_exists( '\HejChris\HejBricks\Msls\Elements\Language_Switcher' ) ) {
		return;
	}

	wp_register_style( 'hejchris-msls-language-switcher', false, array(), HEJCHRIS_MSLS_VERSION );
	wp_add_inline_style( 'hejchris-msls-language-switcher', \HejChris\HejBricks\Msls\Elements\Language_Switcher::base_css() );
	wp_enqueue_style( 'hejchris-msls-language-switcher' );
}
add_action( 'wp_enqueue_scripts', 'hejchris_msls_enqueue_base_css' );

/**
 * Loads the CSS of the SVG flags in the head if the page uses them.
 *
 * Looks at the elements of header, content and footer. Language switchers in
 * components or nested templates load the file while rendering (enqueue_scripts()
 * of the element), and so does the builder canvas.
 *
 * @since 1.1.0
 *
 * @return void
 */
function hejchris_msls_enqueue_flag_css(): void {
	if ( ! hejchris_msls_requirements_met() || ! function_exists( 'bricks_is_builder_main' ) || bricks_is_builder_main() ) {
		return;
	}

	if ( ! class_exists( '\HejChris\HejBricks\Msls\Elements\Language_Switcher' ) || ! isset( \Bricks\Database::$page_data ) ) {
		return;
	}

	foreach ( array( 'header', 'content', 'footer' ) as $area ) {
		$elements = \Bricks\Database::$page_data[ $area ] ?? array();

		foreach ( is_array( $elements ) ? $elements : array() as $element ) {
			if ( 'hejchris-msls-language-switcher' === ( $element['name'] ?? '' )
				&& \HejChris\HejBricks\Msls\Elements\Language_Switcher::uses_svg_flags( (array) ( $element['settings'] ?? array() ) )
			) {
				\HejChris\HejBricks\Msls\Elements\Language_Switcher::enqueue_flag_css();
				return;
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'hejchris_msls_enqueue_flag_css', 11 );
