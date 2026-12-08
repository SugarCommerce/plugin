<?php
/**
 * Autoloader tests.
 *
 * @package SugarCommerce\Plugin
 */

declare( strict_types=1 );

namespace SugarCommerce\Plugin\Tests;

use SugarCommerce\Plugin\Autoloader;
use PHPUnit\Framework\TestCase;

/**
 * One namespace from one folder: a class found by its path, one outside the
 * namespace or the folder passed over, and a folder that is not there
 * refused.
 */
final class AutoloaderTest extends TestCase {

	/**
	 * The fixtures' folder.
	 *
	 * @return string
	 */
	private static function root(): string {
		return (string) realpath( __DIR__ . '/fixtures/autoload' );
	}

	public function test_a_class_is_loaded_from_its_path(): void {
		$this->assertFalse( class_exists( 'SugarCommerce\\Plugin\\Tests\\Loaded\\Admin\\Screen', false ) );
		$this->assertTrue( Autoloader::register( 'SugarCommerce\\Plugin\\Tests\\Loaded', __DIR__ . '/fixtures/autoload/' ) );
		$this->assertTrue( Autoloader::register( 'SugarCommerce\\Plugin\\Tests\\Loaded\\', __DIR__ . '/fixtures/autoload' ), 'Again: nothing more.' );
		$this->assertTrue( class_exists( 'SugarCommerce\\Plugin\\Tests\\Loaded\\Admin\\Screen' ) );
	}

	public function test_only_the_namespace_and_only_inside_the_folder(): void {
		$prefix = 'SugarCommerce\\Plugin\\Tests\\Loaded\\';

		$this->assertSame( self::root() . '/Admin/Screen.php', Autoloader::file( $prefix . 'Admin\\Screen', $prefix, self::root() ) );
		$this->assertNull( Autoloader::file( 'Other\\Admin\\Screen', $prefix, self::root() ) );
		$this->assertNull( Autoloader::file( $prefix . 'Admin\\Missing', $prefix, self::root() ) );
		$this->assertNull( Autoloader::file( $prefix . '..\\outside', $prefix, self::root() ), 'A name that climbs out loads nothing.' );
	}

	public function test_a_folder_that_is_not_there_is_refused(): void {
		$this->assertFalse( Autoloader::register( 'MyShop\\Gateway', __DIR__ . '/fixtures/nowhere' ) );
		$this->assertFalse( Autoloader::register( '', __DIR__ . '/fixtures/autoload' ) );
	}
}
