<?php
/**
 * Translations tests.
 *
 * @package SugarCommerce\Plugin
 */

declare( strict_types=1 );

namespace SugarCommerce\Plugin\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use SugarCommerce\Plugin\Translations;
use WP_Textdomain_Registry;
use WP_Translation_Controller;

require_once __DIR__ . '/stubs/Translations.php';

/**
 * A plugin's own translations: which is read for a locale, and in what order.
 */
final class TranslationsTest extends PluginTestCase {

	/**
	 * The folder of translations.
	 *
	 * @var string
	 */
	private string $folder = '';

	protected function setUp(): void {
		parent::setUp();

		$this->folder = sys_get_temp_dir() . '/translations-' . bin2hex( random_bytes( 4 ) );
		mkdir( $this->folder );

		foreach ( [ 'shop-de_DE', 'shop-ja', 'shop-zh_CN', 'other-fr_FR' ] as $name ) {
			file_put_contents( "{$this->folder}/{$name}.l10n.php", '<?php return [];' );
		}

		$GLOBALS['wp_textdomain_registry']               = new WP_Textdomain_Registry();
		WP_Translation_Controller::get_instance()->read = [];

		Translations::register( 'shop', $this->folder . '/', [ 'library' ] );
	}

	protected function tearDown(): void {
		array_map( 'unlink', (array) glob( $this->folder . '/*' ) );
		rmdir( $this->folder );
		unset( $GLOBALS['wp_textdomain_registry'] );

		parent::tearDown();
	}

	/**
	 * What WordPress is told to read, for a pack that is not there.
	 *
	 * @param string $locale The locale.
	 * @param string $domain The text domain.
	 *
	 * @return string The file's name.
	 */
	private function read( string $locale, string $domain = 'shop' ): string {
		return basename( (string) apply_filters( 'load_translation_file', "/nowhere/{$domain}-{$locale}.l10n.php", $domain, $locale ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function locales(): array {
		return [
			'the locale itself'           => [ 'de_DE', 'shop-de_DE.l10n.php' ],
			'its formal kind'             => [ 'de_DE_formal', 'shop-de_DE.l10n.php' ],
			'another country'             => [ 'de_AT', 'shop-de_DE.l10n.php' ],
			'a locale with no country'    => [ 'ja', 'shop-ja.l10n.php' ],
			'Chinese as it is written'    => [ 'zh_CN', 'shop-zh_CN.l10n.php' ],
			'Chinese written another way' => [ 'zh_TW', 'shop-zh_TW.l10n.php' ],
			'a language there is none of' => [ 'fr_FR', 'shop-fr_FR.l10n.php' ],
			'one that only starts alike'  => [ 'den', 'shop-den.l10n.php' ],
		];
	}

	#[DataProvider( 'locales' )]
	public function test_the_nearest_is_read( string $locale, string $file ): void {
		$this->assertSame( $file, $this->read( $locale ) );
	}

	public function test_a_librarys_domain_reads_the_same_files_and_nobody_elses_does(): void {
		$this->assertSame( 'shop-de_DE.l10n.php', $this->read( 'de_DE', 'library' ) );
		$this->assertSame( 'theirs-de_DE.l10n.php', $this->read( 'de_DE', 'theirs' ) );
		$this->assertSame(
			[
				'shop'    => $this->folder,
				'library' => $this->folder,
			],
			$GLOBALS['wp_textdomain_registry']->paths
		);
	}

	public function test_a_language_pack_comes_first_and_ours_fills_its_gaps(): void {
		$pack = $this->folder . '/pack-de_DE.mo';
		file_put_contents( $pack, 'pack' );

		$this->assertSame( $pack, apply_filters( 'load_translation_file', $pack, 'shop', 'de_DE' ) );
		$this->assertSame( [ 'pack-de_DE.mo shop de_DE', 'shop-de_DE.l10n.php shop de_DE' ], WP_Translation_Controller::get_instance()->read );
	}

	public function test_a_pack_of_only_a_mo_is_waited_for(): void {
		file_put_contents( $this->folder . '/pack-de_DE.mo', 'pack' );

		$this->assertSame( $this->folder . '/pack-de_DE.l10n.php', apply_filters( 'load_translation_file', $this->folder . '/pack-de_DE.l10n.php', 'shop', 'de_DE' ) );
	}

	public function test_a_pack_that_cannot_be_read_is_left_to_wordpress(): void {
		$pack = $this->folder . '/broken-de_DE.mo';
		file_put_contents( $pack, 'broken' );

		$this->assertSame( $pack, apply_filters( 'load_translation_file', $pack, 'shop', 'de_DE' ) );
		$this->assertSame( [], WP_Translation_Controller::get_instance()->read );
	}
}
