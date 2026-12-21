<?php

namespace WordPressCollections\Tests\Unit\Entries;

use PHPUnit\Framework\Attributes\CoversClass;
use WordPressCollections\Entries\Change;
use WordPressCollections\Tests\Unit\TestCase;

#[CoversClass( Change::class )]
final class ChangeTest extends TestCase {

	private static function change(): Change {
		return Change::from(
			array(
				'values' => array( 'price' => '12', 'subtitle' => null ),
				'before' => array( 'price' => '10', 'subtitle' => 'Old' ),
				'user'   => 3,
				'time'   => 1000,
			)
		);
	}

	public function test_nothing_saved_is_empty(): void {
		$change = Change::from( null );
		$this->assertTrue( $change->is_empty() );
		$this->assertSame( 'live', $change->value( 'price', static fn() => 'live' ) );
	}

	public function test_a_waiting_value_wins_from_the_website_even_when_it_was_cleared(): void {
		$live = fn() => $this->fail( 'The website is not read when a value is waiting.' );
		$this->assertSame( '12', self::change()->value( 'price', $live ) );
		$this->assertNull( self::change()->value( 'subtitle', $live ) );
	}

	public function test_changing_a_value_again_keeps_the_first_value_of_the_website(): void {
		$change = self::change();
		$change->put( 'price', '14', '11' );
		$this->assertSame( '14', $change->values['price'] );
		$this->assertSame( '10', $change->before['price'] );
	}

	public function test_it_is_empty_after_dropping_the_last_value(): void {
		$change = self::change();
		$change->drop( 'price' );
		$change->drop( 'subtitle' );
		$this->assertTrue( $change->is_empty() );
		$this->assertSame( array(), $change->before );
	}

	public function test_only_a_third_value_on_the_website_is_a_conflict(): void {
		$this->assertFalse( self::change()->is_overtaken_by( 'price', '10' ), 'still the old value' );
		$this->assertFalse( self::change()->is_overtaken_by( 'price', '12' ), 'already the new value' );
		$this->assertTrue( self::change()->is_overtaken_by( 'price', '11' ) );
	}
}
