<?php

namespace CollectionsDashboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * The hooks are the public API: docs/DEVELOPERS.md lists them for add-on developers.
 * This keeps that list and the code in step.
 */
#[CoversNothing]
final class HooksDocumentedTest extends TestCase {

	private static function root(): string {
		return dirname( __DIR__, 2 );
	}

	/** @return string[] Every wpcollections_ hook the plugin fires. */
	private static function hooks_in_code(): array {
		$root  = self::root();
		$files = array( $root . '/collections-dashboard.php' );
		foreach ( array( 'includes', 'templates' ) as $folder ) {
			$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/' . $folder, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file ) {
				if ( 'php' === $file->getExtension() ) {
					$files[] = $file->getPathname();
				}
			}
		}
		$hooks = array();
		foreach ( $files as $file ) {
			preg_match_all( "/(?:apply_filters|do_action)\(\s*'(wpcollections_[a-z_]+)'/", (string) file_get_contents( $file ), $matches );
			$hooks = array_merge( $hooks, $matches[1] );
		}
		$hooks = array_values( array_unique( $hooks ) );
		sort( $hooks );
		return $hooks;
	}

	public function test_the_code_fires_hooks(): void {
		$this->assertContains( 'wpcollections_fields', self::hooks_in_code() );
	}

	public function test_every_hook_in_the_reference_is_in_the_code(): void {
		preg_match_all( '/^\| (?:Action|Filter) `(wpcollections_[a-z_]+)`/m', (string) file_get_contents( self::root() . '/docs/DEVELOPERS.md' ), $matches );
		$this->assertNotEmpty( $matches[1] );
		$this->assertSame( array(), array_values( array_diff( $matches[1], self::hooks_in_code() ) ), 'These hooks are in docs/DEVELOPERS.md but no longer in the code.' );
	}

	public function test_every_hook_in_the_code_is_documented(): void {
		$docs = implode( "\n", array_map( 'file_get_contents', glob( self::root() . '/docs/*.md' ) ) );
		$missing = array_values( array_filter( self::hooks_in_code(), static fn( string $hook ) => ! str_contains( $docs, '`' . $hook . '`' ) ) );
		$this->assertSame( array(), $missing, 'Add these hooks to the reference in docs/DEVELOPERS.md.' );
	}
}
