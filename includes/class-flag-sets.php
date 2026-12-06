<?php
/**
 * Registry of the flag sets.
 *
 * @package msls-integration-for-bricks
 * @since   1.1.0
 */

namespace HejChris\HejBricks\Msls;

defined( 'ABSPATH' ) || exit;

/**
 * Collects the flag sets from the filter hejchris_msls_flag_sets.
 *
 * The built-in sets use the same filter (see flags.php). A set without a path
 * has no files of its own: its flags come from MSLS.
 *
 * @since 1.1.0
 */
final class Flag_Sets {

	/**
	 * Normalized sets, null until the first access after init.
	 *
	 * @var array<string, array{key: string, label: string, description: string, path: string, url: string, extension: string, ratio: float, supports_circle: bool, manifest: string}>|null
	 */
	private static ?array $sets = null;

	/**
	 * Aspect ratios per set from the manifests: set key => file name => ratio.
	 *
	 * @var array<string, array<string, float>>
	 */
	private static array $ratios = array();

	/**
	 * Returns all registered sets.
	 *
	 * @since 1.1.0
	 *
	 * @return array<string, array{key: string, label: string, description: string, path: string, url: string, extension: string, ratio: float, supports_circle: bool, manifest: string}>
	 */
	public static function all(): array {
		if ( null !== self::$sets ) {
			return self::$sets;
		}

		/**
		 * Filters the flag sets.
		 *
		 * @since 1.1.0
		 *
		 * @param array<string, array<string, mixed>> $sets Set key => definition: label, description, path, url,
		 *                                                  extension, ratio (width / height), supports_circle,
		 *                                                  manifest (optional, path of a JSON file with ratios per file).
		 */
		$registered = apply_filters( 'hejchris_msls_flag_sets', array() );
		$sets       = array();

		foreach ( is_array( $registered ) ? $registered : array() as $key => $set ) {
			$normalized = is_array( $set ) ? self::normalize( (string) $key, $set ) : null;

			if ( null !== $normalized ) {
				$sets[ $normalized['key'] ] = $normalized;
			}
		}

		// Before init, other plugins may not have added their sets yet.
		if ( did_action( 'init' ) ) {
			self::$sets = $sets;
		}

		return $sets;
	}

	/**
	 * Returns one set or null if it is not registered.
	 *
	 * @since 1.1.0
	 *
	 * @param string $key Set key.
	 * @return array{key: string, label: string, description: string, path: string, url: string, extension: string, ratio: float, supports_circle: bool, manifest: string}|null
	 */
	public static function get( string $key ): ?array {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Checks whether a set has its own files (otherwise MSLS provides the flags).
	 *
	 * @since 1.1.0
	 *
	 * @param string $key Set key.
	 * @return bool
	 */
	public static function has_files( string $key ): bool {
		return '' !== ( self::get( $key )['path'] ?? '' );
	}

	/**
	 * Returns URL and aspect ratio of a flag or null if the set has no such file.
	 *
	 * @since 1.1.0
	 *
	 * @param string $key  Set key.
	 * @param string $code Flag code, e.g. de or es-ct.
	 * @return array{url: string, ratio: float}|null
	 */
	public static function flag( string $key, string $code ): ?array {
		$set = self::get( $key );

		// The pattern also keeps filtered codes from leaving the folder of the set.
		if ( null === $set || '' === $set['path'] || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $code ) ) {
			return null;
		}

		$file = $code . '.' . $set['extension'];

		if ( ! is_file( $set['path'] . '/' . $file ) ) {
			return null;
		}

		return array(
			'url'   => $set['url'] . '/' . $file,
			'ratio' => self::manifest_ratios( $set )[ $file ] ?? $set['ratio'],
		);
	}

	/**
	 * Validates a set and fills in the defaults.
	 *
	 * @since 1.1.0
	 *
	 * @param string               $key Set key.
	 * @param array<string, mixed> $set Definition from the filter.
	 * @return array{key: string, label: string, description: string, path: string, url: string, extension: string, ratio: float, supports_circle: bool, manifest: string}|null
	 */
	private static function normalize( string $key, array $set ): ?array {
		$path  = untrailingslashit( (string) ( $set['path'] ?? '' ) );
		$url   = untrailingslashit( (string) ( $set['url'] ?? '' ) );
		$ratio = (float) ( $set['ratio'] ?? 4 / 3 );

		// "global" is the value for the global default in the element.
		if ( '' === $key || 'global' === $key || sanitize_key( $key ) !== $key || ( '' === $path ) !== ( '' === $url ) ) {
			return null;
		}

		return array(
			'key'             => $key,
			'label'           => (string) ( $set['label'] ?? $key ),
			'description'     => (string) ( $set['description'] ?? '' ),
			'path'            => $path,
			'url'             => $url,
			'extension'       => sanitize_key( (string) ( $set['extension'] ?? 'svg' ) ),
			'ratio'           => $ratio > 0 ? $ratio : 4 / 3,
			'supports_circle' => ! empty( $set['supports_circle'] ),
			'manifest'        => (string) ( $set['manifest'] ?? '' ),
		);
	}

	/**
	 * Reads the aspect ratios per file from the manifest of a set.
	 *
	 * @since 1.1.0
	 *
	 * @param array{key: string, manifest: string} $set Normalized set.
	 * @return array<string, float> File name => ratio.
	 */
	private static function manifest_ratios( array $set ): array {
		if ( isset( self::$ratios[ $set['key'] ] ) ) {
			return self::$ratios[ $set['key'] ];
		}

		$ratios = array();

		if ( '' !== $set['manifest'] && is_readable( $set['manifest'] ) ) {
			$manifest = wp_json_file_decode( $set['manifest'], array( 'associative' => true ) );

			foreach ( (array) ( $manifest['files'] ?? array() ) as $file => $data ) {
				$ratio = (float) ( $data['ratio'] ?? 0 );

				if ( $ratio > 0 ) {
					$ratios[ (string) $file ] = $ratio;
				}
			}
		}

		self::$ratios[ $set['key'] ] = $ratios;

		return $ratios;
	}
}
