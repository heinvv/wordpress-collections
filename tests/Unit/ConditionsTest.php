<?php

namespace CollectionsDashboard\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use CollectionsDashboard\Conditions;

#[CoversClass( Conditions::class )]
final class ConditionsTest extends TestCase {

	private static function rule( string $operator, string $value, string $field = 'field_colour' ): array {
		return array(
			'field'    => $field,
			'operator' => $operator,
			'value'    => $value,
		);
	}

	public function test_a_field_without_conditions_is_shown(): void {
		$this->assertTrue( Conditions::are_met( array(), array() ) );
	}

	/** @return iterable<string, array{array, mixed, bool}> */
	public static function single_rules(): iterable {
		yield 'equal, any case'              => array( self::rule( '==', 'Red' ), 'red', true );
		yield 'not equal'                    => array( self::rule( '==', 'red' ), 'blue', false );
		yield 'different'                    => array( self::rule( '!=', 'red' ), 'blue', true );
		yield 'one of a checkbox list'       => array( self::rule( '==', 'blue' ), array( 'red', 'blue' ), true );
		yield 'ticked true/false is 1'       => array( self::rule( '==', '1' ), true, true );
		yield 'empty true/false is 0'        => array( self::rule( '==', '0' ), false, true );
		yield 'empty'                        => array( self::rule( '==empty', '' ), '', true );
		yield 'not empty, empty list'        => array( self::rule( '!=empty', '' ), array(), false );
		yield 'not empty, a chosen post'     => array( self::rule( '!=empty', '' ), array( 'id' => 3 ), true );
		yield 'contains'                     => array( self::rule( '==contains', 'oat' ), 'Boat', true );
		yield 'does not contain'             => array( self::rule( '!=contains', 'oat' ), 'Car', true );
		yield 'pattern'                      => array( self::rule( '==pattern', '^\d{4}$' ), '2027', true );
		yield 'invalid pattern is no match'  => array( self::rule( '==pattern', '(' ), 'x', false );
		yield 'greater than'                 => array( self::rule( '>', '2' ), 3, true );
		yield 'fewer rows than'              => array( self::rule( '<', '2' ), array( 'a', 'b' ), false );
	}

	#[DataProvider( 'single_rules' )]
	public function test_a_single_rule( array $rule, mixed $value, bool $expected ): void {
		$this->assertSame( $expected, Conditions::are_met( array( array( $rule ) ), array( 'field_colour' => $value ) ) );
	}

	public function test_every_rule_in_a_group_and_any_group(): void {
		$groups = array(
			array( self::rule( '==', 'red' ), self::rule( '==', '1', 'field_sale' ) ),
			array( self::rule( '==', 'blue' ) ),
		);
		$this->assertFalse( Conditions::are_met( $groups, array( 'field_colour' => 'red', 'field_sale' => false ) ) );
		$this->assertTrue( Conditions::are_met( $groups, array( 'field_colour' => 'red', 'field_sale' => true ) ) );
		$this->assertTrue( Conditions::are_met( $groups, array( 'field_colour' => 'blue', 'field_sale' => false ) ) );
	}

	public function test_rules_about_fields_outside_the_form_are_ignored(): void {
		$this->assertTrue( Conditions::are_met( array( array( self::rule( '==', 'red', 'field_elsewhere' ) ) ), array() ) );
	}

	private static function field( string $id, array $more = array() ): array {
		return $more + array(
			'id'         => $id,
			'key'        => 'field_' . $id,
			'conditions' => array(),
		);
	}

	public function test_a_field_depends_on_the_changed_field_that_its_rule_points_at(): void {
		$colour = self::field( 'colour' );
		$shade  = self::field( 'shade', array( 'conditions' => array( array( self::rule( '==', 'red' ) ) ) ) );
		$fields = array( $colour, $shade );
		$this->assertTrue( Conditions::depend_on( $shade, array( 'colour' ), $fields ) );
		$this->assertFalse( Conditions::depend_on( $shade, array( 'size' ), $fields ), 'another field changed' );
		$this->assertFalse( Conditions::depend_on( $shade, array( 'shade' ), $fields ), 'the field itself changed' );
		$this->assertFalse( Conditions::depend_on( $colour, array( 'shade' ), $fields ), 'no rules' );
	}

	public function test_a_rule_inside_rows_can_depend_on_a_field_inside_a_group(): void {
		$group = self::field( 'look', array( 'subFields' => array( self::field( 'colour' ) ) ) );
		$shade = self::field( 'shade', array( 'conditions' => array( array( self::rule( '==', 'red' ) ) ) ) );
		$rows  = self::field( 'rows', array( 'layouts' => array( array( 'subFields' => array( $shade ) ) ) ) );
		$this->assertTrue( Conditions::depend_on( $rows, array( 'look' ), array( $group, $rows ) ) );
	}
}
