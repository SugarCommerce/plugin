<?php
/**
 * Translations
 *
 * @package SugarCommerce\Plugin
 */

declare( strict_types=1 );

namespace SugarCommerce\Plugin;

use WP_Translation_Controller;
use WP_Textdomain_Registry;

/**
 * The translations a plugin brings with it.
 *
 * WordPress reads a plugin's own `languages` folder only for the very
 * locale a file is named for, and not at all once a language pack is
 * installed, however little of the plugin the pack translates. This reads
 * the folder's `{domain}-{locale}.l10n.php` files for:
 *
 * - the locale itself;
 * - a near one with no file: `de_AT` and `de_DE_formal` read `de_DE`. Not
 *   Chinese, whose locales are written differently;
 * - whatever an installed language pack leaves out. The pack's own words
 *   always win.
 *
 * Nothing is read until WordPress wants a string, and nothing for a site in
 * a language the folder has none for.
 *
 *     Translations::register( 'my-plugin', __DIR__ . '/languages' );
 *
 * @since 1.0.0
 */
final class Translations {

	/**
	 * Languages whose locales do not stand in for one another.
	 *
	 * @since 1.0.0
	 */
	private const APART = [ 'zh' ];

	/**
	 * The folder's locales, once it has been looked in.
	 *
	 * @var array<int, string>|null
	 * @since 1.0.0
	 */
	private ?array $locales = null;

	/**
	 * A plugin's translations.
	 *
	 * @param string             $domain  The text domain its files are named for.
	 * @param string             $folder  The folder they are in.
	 * @param array<int, string> $domains Every text domain they are for.
	 * @since 1.0.0
	 */
	private function __construct(
		private string $domain,
		private string $folder,
		private array $domains
	) {}

	/**
	 * Use a folder's translations. Call it as the plugin loads.
	 *
	 * @param string             $domain The text domain.
	 * @param string             $folder The folder.
	 * @param array<int, string> $others Other text domains the same files answer
	 *                                   for: a bundled library's own, until a
	 *                                   build gives its strings the plugin's.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( string $domain, string $folder, array $others = [] ): void {
		$translations = new self( $domain, rtrim( $folder, '/\\' ), [ $domain, ...$others ] );
		$registry     = $GLOBALS['wp_textdomain_registry'] ?? null;

		// WordPress asks for the strings of a domain only where it has been
		// told of a folder.
		if ( $registry instanceof WP_Textdomain_Registry ) {
			foreach ( $translations->domains as $name ) {
				$registry->set_custom_path( $name, $translations->folder );
			}
		}

		add_filter( 'load_translation_file', [ $translations, 'file' ], 10, 3 );
	}

	/**
	 * The file to read for a locale: the one asked for where there is one,
	 * with ours after it for what it leaves out, and ours where there is not.
	 *
	 * @param mixed $file   The file WordPress would read.
	 * @param mixed $domain The text domain.
	 * @param mixed $locale The locale.
	 *
	 * @return mixed
	 * @since 1.0.0
	 */
	public function file( $file, $domain, $locale = '' ) {
		if ( ! in_array( $domain, $this->domains, true ) || ! is_string( $file ) ) {
			return $file;
		}

		$ours = $this->nearest( (string) $locale );

		if ( null === $ours || $ours === $file ) {
			return $file;
		}

		if ( ! is_readable( $file ) ) {
			// The .l10n.php is asked for first, and the .mo of a pack that
			// has only that straight after.
			return is_readable( (string) preg_replace( '/\.l10n\.php$/', '.mo', $file ) ) ? $file : $ours;
		}

		// WordPress looks in a domain's files in the order they were read,
		// and reading one again does nothing.
		$controller = WP_Translation_Controller::get_instance();

		if ( $controller->load_file( $file, (string) $domain, (string) $locale ) ) {
			$controller->load_file( $ours, (string) $domain, (string) $locale );
		}

		return $file;
	}

	/**
	 * Our file for a locale.
	 *
	 * @param string $locale The locale.
	 *
	 * @return string|null Null when the folder has nothing near it.
	 * @since 1.0.0
	 */
	private function nearest( string $locale ): ?string {
		$parts   = explode( '_', $locale );
		$locales = $this->locales();
		$found   = null;

		foreach ( [ $locale, implode( '_', array_slice( $parts, 0, 2 ) ) ] as $exact ) {
			if ( in_array( $exact, $locales, true ) ) {
				$found = $exact;
				break;
			}
		}

		if ( null === $found && ! in_array( $parts[0], self::APART, true ) ) {
			foreach ( $locales as $other ) {
				if ( explode( '_', $other )[0] === $parts[0] ) {
					$found = $other;
					break;
				}
			}
		}

		return null === $found ? null : "{$this->folder}/{$this->domain}-{$found}.l10n.php";
	}

	/**
	 * The locales the folder has a file for.
	 *
	 * @return array<int, string>
	 * @since 1.0.0
	 */
	private function locales(): array {
		if ( null === $this->locales ) {
			$this->locales = array_map(
				fn( string $file ): string => substr( basename( $file, '.l10n.php' ), strlen( $this->domain ) + 1 ),
				(array) glob( "{$this->folder}/{$this->domain}-*.l10n.php" )
			);
		}

		return $this->locales;
	}
}
