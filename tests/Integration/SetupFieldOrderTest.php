<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\FieldCustomizer;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;

/** An administrator puts the fields of a form in order, renames them and moves them to the side column in Setup. */
final class SetupFieldOrderTest extends RestTestCase {

	private int $post;

	public function set_up(): void {
		parent::set_up();
		FieldCustomizer::reset();
		$this->post = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_post_meta( $this->post, 'price', '12' );
		update_post_meta( $this->post, 'origin', 'Gent' );
	}

	public function tear_down(): void {
		FieldCustomizer::reset();
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function detector(): FieldDetector {
		return new FieldDetector( new Settings() );
	}

	/** Saves Setup for posts as the form would send it: every field in the given order, with their ticks. */
	private function save( array $order, array $changes = array() ): void {
		$this->person( 'administrator' );
		$fields = array();
		foreach ( $this->detector()->fields( 'post', $this->post ) as $field ) {
			$fields[ $field['id'] ] = array_merge(
				array(
					'form'  => $field['inForm'] ? '1' : '',
					'place' => FieldDetector::is_aside( $field ) ? 'aside' : 'main',
				),
				$changes[ $field['id'] ] ?? array()
			);
		}
		$notice = ( new SetupAdmin( new Settings(), $this->detector() ) )->save(
			array(
				'do'         => 'collection',
				'collection' => 'post',
				'enabled'    => '1',
				'order'      => $order,
				'fields'     => $fields,
			)
		);
		$this->assertSame( 'success', $notice[0] );
	}

	private function form(): array {
		$this->person( Role::NAME );
		return $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['fields'];
	}

	public function test_the_form_follows_the_order_from_setup_and_new_fields_go_last(): void {
		$this->save( array( 'meta:origin', 'meta:price', 'core:post_title' ) );
		update_post_meta( $this->post, 'grape', 'Merlot' );
		$this->detector()->forget();

		$ids = array_column( $this->form(), 'id' );
		$this->assertSame( array( 'meta:origin', 'meta:price', 'core:post_title' ), array_slice( $ids, 0, 3 ) );
		$this->assertSame( 'meta:grape', end( $ids ), 'A field that is new since Setup was saved comes last.' );
	}

	public function test_before_and_after_in_code_still_win(): void {
		wpcollections_customize_field( array( 'name' => 'price' ), array( 'before' => 'core:post_title' ) );
		$this->save( array( 'core:post_title', 'meta:origin', 'meta:price' ) );

		$this->assertSame( array( 'meta:price', 'core:post_title', 'meta:origin' ), array_slice( array_column( $this->form(), 'id' ), 0, 3 ) );
	}

	public function test_a_label_from_setup_replaces_the_field_name(): void {
		$this->save(
			array(),
			array(
				'meta:price'  => array( 'label' => '  Price per bottle ' ),
				'meta:origin' => array( 'label' => 'Origin' ),
			)
		);

		$fields = array_column( $this->form(), null, 'id' );
		$this->assertSame( 'Price per bottle', $fields['meta:price']['label'] );
		$this->assertSame( 'Origin', $fields['meta:origin']['label'] );
		$this->assertSame( '', ( new Settings() )->field_label( 'post', 'meta:origin' ), 'A label that is the field’s own name is not saved.' );
	}

	public function test_fields_move_between_the_form_and_the_side_column(): void {
		$this->save(
			array(),
			array(
				'meta:price'          => array( 'place' => 'aside' ),
				'core:featured_image' => array( 'place' => 'main' ),
			)
		);

		$fields = array_column( $this->form(), null, 'id' );
		$this->assertSame( 'aside', $fields['meta:price']['placement'] );
		$this->assertSame( 'main', $fields['core:featured_image']['placement'] );
		$this->assertSame( 'aside', $fields['core:post_status']['placement'] ?? 'aside', 'Fields left where they were stay there.' );
	}

	public function test_setup_shows_the_form_and_the_side_column_in_their_order(): void {
		$this->save( array( 'meta:price', 'core:post_title' ), array( 'meta:origin' => array( 'place' => 'aside' ) ) );
		$_GET['collection'] = 'post';
		ob_start();
		( new SetupAdmin( new Settings(), $this->detector() ) )->render();
		$html = (string) ob_get_clean();
		unset( $_GET['collection'] );

		$aside = substr( $html, (int) strpos( $html, 'data-place="aside"' ) );
		$this->assertLessThan( strpos( $html, 'value="core:post_title"' ), strpos( $html, 'value="meta:price"' ) );
		$this->assertStringContainsString( 'name="order[]" value="meta:origin"', $aside );
		$this->assertStringNotContainsString( 'name="order[]" value="meta:price"', $aside );
		$this->assertStringContainsString( 'Move Origin up', $html );
	}
}
