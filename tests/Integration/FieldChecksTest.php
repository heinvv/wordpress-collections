<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class FieldChecksTest extends RestTestCase {

	private const GROUP = 'group_field_checks';

	private int $post;

	private array $related;

	public function set_up(): void {
		parent::set_up();
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Checks',
				'fields'   => array(
					array( 'key' => 'field_check_picks', 'name' => 'picks', 'label' => 'Picks', 'type' => 'relationship', 'post_type' => array( 'post' ), 'max' => 2 ),
					array(
						'key'        => 'field_check_box',
						'name'       => 'box',
						'label'      => 'Box',
						'type'       => 'group',
						'sub_fields' => array(
							array( 'key' => 'field_check_inner_picks', 'name' => 'inner_picks', 'label' => 'Inner picks', 'type' => 'relationship', 'post_type' => array( 'post' ), 'max' => 1 ),
							array( 'key' => 'field_check_needs_reason', 'name' => 'needs_reason', 'label' => 'Needs a reason', 'type' => 'true_false' ),
							array(
								'key'               => 'field_check_reason',
								'name'              => 'reason',
								'label'             => 'Reason',
								'type'              => 'text',
								'required'          => 1,
								'conditional_logic' => array( array( array( 'field' => 'field_check_needs_reason', 'operator' => '==', 'value' => '1' ) ) ),
							),
						),
					),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			)
		);
		update_option( 'wpcollections_settings', array( 'collections' => array(), 'test' => $this->name() ) );
		$this->post    = self::factory()->post->create( array( 'post_title' => 'Checked' ) );
		$this->related = self::factory()->post->create_many( 3 );
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function save( array $values ): \WP_REST_Response {
		return $this->call( 'PUT', '/items/entry/' . $this->post, array( 'values' => $values ) );
	}

	private function problems( array $values ): array {
		$answer = $this->save( $values );
		return 422 === $answer->get_status() ? $answer->get_data()['data']['fields'] : array();
	}

	private function box( array $inner_picks, bool $needs_reason, string $reason = '' ): array {
		return array(
			'acf:field_check_box' => array(
				'field_check_inner_picks'  => $inner_picks,
				'field_check_needs_reason' => $needs_reason,
				'field_check_reason'       => $reason,
			),
		);
	}

	public function test_a_relationship_takes_no_more_entries_than_its_maximum(): void {
		$this->assertSame(
			array( 'acf:field_check_picks' => 'Picks takes at most 2 items.' ),
			$this->problems( array( 'acf:field_check_picks' => $this->related ) )
		);
		$this->assertSame( array(), $this->problems( array( 'acf:field_check_picks' => array_slice( $this->related, 0, 2 ) ) ) );
	}

	public function test_the_maximum_is_checked_inside_a_group_too(): void {
		$this->assertSame(
			array( 'acf:field_check_box' => 'Inner picks takes at most 1 item.' ),
			$this->problems( $this->box( array_slice( $this->related, 0, 2 ), false ) )
		);
	}

	public function test_a_required_sub_field_that_is_hidden_by_its_condition_is_not_missing(): void {
		$this->assertSame( array(), $this->problems( $this->box( array(), false ) ) );
	}

	public function test_a_required_sub_field_that_shows_must_be_filled_in(): void {
		$problems = $this->problems( $this->box( array(), true ) );

		$this->assertArrayHasKey( 'acf:field_check_box', $problems );
		$this->assertSame( array(), $this->problems( $this->box( array(), true, 'Because' ) ) );
	}

	public function test_a_field_a_plugin_adds_with_a_source_of_its_own_is_read_and_published_through_its_hooks(): void {
		$stored = array();
		add_filter(
			'wpcollections_fields',
			static fn( array $fields, string $post_type ) => 'post' === $post_type
				? array_merge( $fields, array( \CollectionsDashboard\Sources\Field::describe( 'mine:stars', 'mine', 'number', 'Stars', 'stars' ) ) )
				: $fields,
			10,
			2
		);
		add_filter( 'wpcollections_read_value', static fn( $value, array $field, $object_id ) => 'mine' === $field['source'] ? $stored[ $object_id ] ?? 3 : $value, 10, 3 );
		add_action(
			'wpcollections_write_value',
			static function ( array $field, $object_id, $value ) use ( &$stored ): void {
				$stored[ $object_id ] = $value;
			},
			10,
			3
		);
		update_option( 'wpcollections_settings', array( 'collections' => array(), 'test' => $this->name() . '-with-stars' ) );

		$this->assertSame( '3', ( (array) $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['values'] )['mine:stars'] );
		$this->save( array( 'mine:stars' => 5 ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->post ) ) ) );

		$this->assertSame( array( $this->post => '5' ), $stored );
	}

	public function test_a_value_the_source_cannot_read_is_empty(): void {
		add_filter( 'acf/load_value/key=field_check_picks', static fn() => new \WP_Error( 'broken', 'Cannot read' ) );

		$this->assertNull( ( (array) $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['values'] )['acf:field_check_picks'] );
	}
}
