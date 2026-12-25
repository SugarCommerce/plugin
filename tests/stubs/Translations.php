<?php
/**
 * WordPress's two translation classes, as much of them as Translations uses.
 *
 * @package SugarCommerce\Plugin
 */

// phpcs:disable Generic.Files.OneObjectStructurePerFile

/** Where a domain's files are. */
class WP_Textdomain_Registry {

	/** @var array<string, string> */
	public array $paths = [];

	public function set_custom_path( $domain, $path ) {
		$this->paths[ $domain ] = $path;
	}
}

/** What has been read, in order. */
class WP_Translation_Controller {

	/** @var array<int, string> */
	public array $read = [];

	private static ?self $instance = null;

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	public function load_file( string $file, string $domain = 'default', ?string $locale = null ): bool {
		if ( str_contains( $file, 'broken' ) ) {
			return false;
		}

		$this->read[] = basename( $file ) . " {$domain} {$locale}";

		return true;
	}
}
