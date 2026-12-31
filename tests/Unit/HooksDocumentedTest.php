<?php

namespace CollectionsDashboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class HooksDocumentedTest extends TestCase {

	private const HOOK_FIRED_IN_CODE = "/(?:apply_filters|do_action)\(\s*'(wpcollections_[a-z_]+)'/";

	private const HOOK_ROW_IN_THE_REFERENCE = '/^\| (?:Action|Filter) `(wpcollections_[a-z_]+)` \|(?:.*\|)? (?<since>\d+\.\d+\.\d+) \|$/m';

	private static function repository_root(): string {
		return dirname( __DIR__, 2 );
	}

	private static function hooks_fired_in_code(): array {
		$hooks = array();
		foreach ( self::php_files_that_may_fire_hooks() as $file ) {
			preg_match_all( self::HOOK_FIRED_IN_CODE, (string) file_get_contents( $file ), $matches );
			$hooks = array_merge( $hooks, $matches[1] );
		}
		$hooks = array_values( array_unique( $hooks ) );
		sort( $hooks );
		return $hooks;
	}

	private static function php_files_that_may_fire_hooks(): array {
		$root  = self::repository_root();
		$files = array( $root . '/collections-dashboard.php' );
		foreach ( array( 'includes', 'templates' ) as $folder ) {
			$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/' . $folder, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file ) {
				if ( 'php' === $file->getExtension() ) {
					$files[] = $file->getPathname();
				}
			}
		}
		return $files;
	}

	private static function hooks_in_reference_with_since(): array {
		preg_match_all( self::HOOK_ROW_IN_THE_REFERENCE, (string) file_get_contents( self::repository_root() . '/docs/DEVELOPERS.md' ), $matches );
		return $matches[1];
	}

	public function test_the_code_fires_hooks(): void {
		$this->assertContains( 'wpcollections_fields', self::hooks_fired_in_code() );
	}

	public function test_every_hook_in_the_reference_is_in_the_code(): void {
		$hooks_in_the_reference = self::hooks_in_reference_with_since();
		$this->assertNotEmpty( $hooks_in_the_reference );
		$this->assertSame( array(), array_values( array_diff( $hooks_in_the_reference, self::hooks_fired_in_code() ) ), 'These hooks are in docs/DEVELOPERS.md but no longer in the code.' );
	}

	public function test_every_hook_in_the_code_is_in_the_reference_with_since_when(): void {
		$hooks_missing_from_the_reference = array_values( array_diff( self::hooks_fired_in_code(), self::hooks_in_reference_with_since() ) );
		$this->assertSame( array(), $hooks_missing_from_the_reference, 'Add these hooks to the reference in docs/DEVELOPERS.md, with the version they came in.' );
	}
}
