<?php
/**
 * Autoloader
 *
 * @package SugarCommerce\Plugin
 */

declare( strict_types=1 );

namespace SugarCommerce\Plugin;

/**
 * PSR-4 for one namespace from one folder, for a plugin that ships no
 * Composer autoloader of its own -- an add-on that bundles nothing because
 * the plugin it extends bundles everything:
 *
 *     Autoloader::register( 'MyShop\\Gateway\\', __DIR__ . '/src' );
 *
 * `MyShop\Gateway\Admin\Screen` is `src/Admin/Screen.php`. A class not
 * under the prefix, or with no file, is passed on to the next loader. The
 * file is resolved with realpath() and loaded only when it is inside the
 * folder, so a name that climbs out of it (`..`) loads nothing.
 *
 * @since 1.0.0
 */
final class Autoloader {

	/**
	 * Register a namespace's folder. Registering the same pair again does
	 * nothing.
	 *
	 * @param string $prefix The namespace, with or without its trailing
	 *                       backslash.
	 * @param string $dir    The folder its classes are in.
	 *
	 * @return bool False when the folder is not there.
	 * @since 1.0.0
	 */
	public static function register( string $prefix, string $dir ): bool {
		static $registered = [];

		$prefix = trim( $prefix, '\\' ) . '\\';
		$root   = realpath( $dir );

		if ( '\\' === $prefix || false === $root || ! is_dir( $root ) ) {
			return false;
		}

		if ( isset( $registered[ $prefix . $root ] ) ) {
			return true;
		}

		$registered[ $prefix . $root ] = true;

		spl_autoload_register(
			static function ( string $name ) use ( $prefix, $root ): void {
				$file = self::file( $name, $prefix, $root );

				if ( null !== $file ) {
					require_once $file;
				}
			}
		);

		return true;
	}

	/**
	 * The file a class is in, when it is one of the namespace's.
	 *
	 * @param string $name   The class name.
	 * @param string $prefix The namespace, with its trailing backslash.
	 * @param string $root   The folder, resolved.
	 *
	 * @return string|null Null when the class is not the namespace's, has no
	 *                     file, or names one outside the folder.
	 * @since 1.0.0
	 */
	public static function file( string $name, string $prefix, string $root ): ?string {
		if ( ! str_starts_with( $name, $prefix ) ) {
			return null;
		}

		$real = realpath( $root . '/' . str_replace( '\\', '/', substr( $name, strlen( $prefix ) ) ) . '.php' );

		return false !== $real && str_starts_with( $real, $root . DIRECTORY_SEPARATOR ) ? $real : null;
	}
}
