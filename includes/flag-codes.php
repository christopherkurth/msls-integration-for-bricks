<?php
/**
 * Flag codes: MSLS file names and locales to the codes of the SVG flag sets.
 *
 * Plain PHP without WordPress functions: the release tooling uses the same
 * function to decide which flag files are bundled.
 *
 * @package msls-integration-for-bricks
 * @since   1.1.0
 * @since   1.1.1 Maps Luganda (lug) to the flag of Uganda.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Special file names of MSLS (without extension) => flag code.
 * "ia" (ca_valencia) and "90" (pt_PT_ao90) are entries of the MSLS map that
 * point to files that do not exist. "lug" (Luganda) has no entry in the MSLS
 * map, so MSLS derives the file name from the locale; it gets the flag of Uganda.
 */
const HEJCHRIS_MSLS_FLAG_ALIASES = array(
	'arableague'    => 'arab',
	'catalonia'     => 'es-ct',
	'england'       => 'gb-eng',
	'europeanunion' => 'eu',
	'scotland'      => 'gb-sct',
	'wales'         => 'gb-wls',
	'ia'            => 'es',
	'90'            => 'pt',
	'lug'           => 'ug',
);

/*
 * Languages with their own regional flag: language => flag code.
 * Only used if the flag set has the file.
 */
const HEJCHRIS_MSLS_FLAG_REGIONS = array(
	'ca' => 'es-ct',
	'eu' => 'es-pv',
	'gl' => 'es-ga',
	'cy' => 'gb-wls',
	'gd' => 'gb-sct',
);

/**
 * Returns the possible flag codes of a locale, the preferred one first.
 *
 * The regional flag applies to the plain language (gl) and to language plus
 * country (gl_ES), not to variants such as ca_valencia.
 *
 * @since 1.1.0
 *
 * @param string $locale    WordPress locale, e.g. de_DE.
 * @param string $msls_name File name of the MSLS flag without extension, e.g. de or catalonia.
 * @return array<int, string> One or two codes. The last one is the country code as MSLS determines it.
 */
function hejchris_msls_flag_candidates( string $locale, string $msls_name ): array {
	$codes = array();

	if ( preg_match( '/^([a-z]{2,3})(?:_[A-Z]{2})?$/', $locale, $matches ) && isset( HEJCHRIS_MSLS_FLAG_REGIONS[ $matches[1] ] ) ) {
		$codes[] = HEJCHRIS_MSLS_FLAG_REGIONS[ $matches[1] ];
	}

	$codes[] = HEJCHRIS_MSLS_FLAG_ALIASES[ $msls_name ] ?? strtolower( $msls_name );

	return array_values( array_unique( $codes ) );
}
