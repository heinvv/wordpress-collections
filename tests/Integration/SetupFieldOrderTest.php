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

		// Fields on a tab of their own, such as SEO, are not part of this order.
		$ids = array_column( array_filter( $this->form(), static fn( array $field ) => ! isset( $field['tab'] ) ), 'id' );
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

	public function test_the_setup_screen_gets_the_form_and_the_side_column_in_their_order(): void {
		$this->save( array( 'meta:price', 'core:post_title' ), array( 'meta:origin' => array( 'place' => 'aside', 'label' => 'Made in' ) ) );

		$fields = $this->call( 'GET', '/admin/setup/post' )->get_data()['fields'];
		$ids    = array_column( $fields, 'id' );
		$by_id  = array_column( $fields, null, 'id' );
		$this->assertLessThan( array_search( 'core:post_title', $ids, true ), array_search( 'meta:price', $ids, true ) );
		$this->assertSame( 'aside', $by_id['meta:origin']['place'] );
		$this->assertSame( 'main', $by_id['meta:price']['place'] );
		$this->assertSame( array( 'Origin', 'Made in' ), array( $by_id['meta:origin']['label'], $by_id['meta:origin']['custom'] ) );
		$this->assertTrue( $by_id['core:post_title']['fixed'] );
	}

	public function test_the_setup_screen_saves_order_labels_and_columns(): void {
		$this->person( 'administrator' );
		$saved = $this->call(
			'PUT',
			'/admin/setup/post',
			array(
				'enabled' => true,
				'fields'  => array(
					array( 'id' => 'meta:origin', 'form' => true, 'label' => 'Made in', 'place' => 'main' ),
					array( 'id' => 'core:post_title', 'form' => true, 'label' => '', 'place' => 'main' ),
					array( 'id' => 'meta:price', 'form' => true, 'list' => true, 'label' => '', 'place' => 'aside' ),
				),
			)
		);
		$this->assertSame( 200, $saved->get_status(), wp_json_encode( $saved->get_data() ) );

		$fields = array_column( $this->form(), null, 'id' );
		$this->assertSame( array( 'meta:origin', 'core:post_title' ), array_slice( array_keys( $fields ), 0, 2 ) );
		$this->assertSame( 'Made in', $fields['meta:origin']['label'] );
		$this->assertSame( 'aside', $fields['meta:price']['placement'] );
	}
}
