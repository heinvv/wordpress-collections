<?php

namespace CollectionsDashboard\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Settings;

#[CoversClass( Settings::class )]
final class SettingsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'home_url' )->alias( static fn( string $path = '' ) => 'https://example.test' . $path );
	}

	public function test_defaults_when_nothing_is_saved(): void {
		Functions\when( 'get_option' )->justReturn( array() );
		$settings = new Settings();

		$this->assertSame( 'data', $settings->path() );
		$this->assertSame( 'https://example.test/data', $settings->url() );
		$this->assertTrue( $settings->is_enabled( 'post' ), 'Collections are on until someone turns them off.' );
	}

	public function test_a_saved_address_and_hidden_collection(): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				'path'        => 'content',
				'collections' => array( 'page' => array( 'enabled' => false ) ),
			)
		);
		$settings = new Settings();

		$this->assertSame( 'https://example.test/content/changes', $settings->url( '/changes' ) );
		$this->assertFalse( $settings->is_enabled( 'page' ) );
	}

	public function test_broken_saved_settings_fall_back_to_defaults(): void {
		Functions\when( 'get_option' )->justReturn( array( 'path' => '', 'collections' => 'nonsense' ) );
		$this->assertSame( array( 'path' => 'data', 'collections' => array(), 'menu' => array() ), ( new Settings() )->all() );
	}

	public function test_field_visibility_uses_the_field_defaults_until_saved(): void {
		Functions\when( 'get_option' )->justReturn( array( 'collections' => array( 'post' => array( 'fields' => array( 'acf:price' => array( 'list' => true ) ) ) ) ) );
		$settings = new Settings();

		$this->assertSame( array( 'form' => true, 'list' => true ), $settings->field_visibility( 'post', 'acf:price', true, false ) );
		$this->assertSame( array( 'form' => false, 'list' => false ), $settings->field_visibility( 'post', 'acf:other', false, false ) );
	}

	public function test_a_collection_without_a_saved_choice_uses_the_given_default(): void {
		Functions\when( 'get_option' )->justReturn( array( 'collections' => array( 'ticket' => array( 'enabled' => true ) ) ) );
		$settings = new Settings();

		$this->assertFalse( $settings->is_enabled( 'log', false ) );
		$this->assertTrue( $settings->is_enabled( 'ticket', false ), 'A saved choice wins over the default.' );
	}
}
