<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\Role;

/**
 * An ACF field group that only applies to posts in a category, as its location rules say.
 * The form shows it as soon as someone picks that category, also before saving.
 */
final class AcfTermLocationTest extends RestTestCase {

	private int $news;
	private int $events;
	private string $group;
	private string $field;

	public function set_up(): void {
		parent::set_up();
		$this->news   = self::factory()->category->create( array( 'slug' => 'news-' . strtolower( $this->name() ) ) );
		$this->events = self::factory()->category->create( array( 'slug' => 'events-' . strtolower( $this->name() ) ) );
		// ACF remembers a group by its key for the whole run, so each test has its own.
		$this->group = 'group_news_' . $this->name();
		$this->field = 'field_source_' . $this->name();
		acf_add_local_field_group(
			array(
				'key'      => $this->group,
				'title'    => 'News',
				'fields'   => array( array( 'key' => $this->field, 'name' => 'news_source', 'label' => 'Source', 'type' => 'text' ) ),
				'location' => array( array( array( 'param' => 'post_category', 'operator' => '==', 'value' => 'category:' . get_term( $this->news )->slug ) ) ),
			)
		);
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( $this->group );
		acf_remove_local_field_group( 'group_pages_' . $this->name() );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function post_in( int $category ): int {
		return self::factory()->post->create( array( 'post_status' => 'publish', 'post_category' => array( $category ) ) );
	}

	private function form( int $post ): array {
		return array_column( $this->call( 'GET', '/items/entry/' . $post )->get_data()['fields'], null, 'id' );
	}

	private function shows( array $field, array $categories ): bool {
		return Conditions::are_met( $field['conditions'], array( 'taxonomy:category' => $categories ) );
	}

	public function test_the_group_comes_with_the_category_as_its_condition(): void {
		$field = $this->form( $this->post_in( $this->events ) )[ 'acf:' . $this->field ] ?? null;

		$this->assertNotNull( $field, 'The group is in the form of a post in another category, waiting for the category.' );
		$this->assertFalse( $this->shows( $field, array( $this->events ) ) );
		$this->assertTrue( $this->shows( $field, array( $this->events, $this->news ) ) );
	}

	public function test_a_new_entry_shows_the_group_only_with_the_category(): void {
		$fields = array_column( $this->call( 'GET', '/collections/post' )->get_data()['fields'], null, 'id' );

		$this->assertFalse( $this->shows( $fields[ 'acf:' . $this->field ], array() ) );
		$this->assertTrue( $this->shows( $fields[ 'acf:' . $this->field ], array( $this->news ) ) );
	}

	public function test_choosing_the_category_and_filling_the_field_in_one_go_is_kept(): void {
		$post = $this->post_in( $this->events );

		$saved = $this->call( 'PUT', '/items/entry/' . $post, array( 'values' => array( 'taxonomy:category' => array( $this->news ), 'acf:' . $this->field => 'Reuters' ) ) );
		$this->assertSame( 200, $saved->get_status(), wp_json_encode( $saved->get_data() ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $post ) ) ) );

		$this->assertSame( 'Reuters', get_field( 'news_source', $post ) );
		$this->assertSame( array( $this->news ), wp_get_post_categories( $post ) );
	}

	public function test_without_categories_in_the_form_the_saved_ones_decide(): void {
		$this->person( 'administrator' );
		update_option( 'wpcollections_settings', array( 'collections' => array( 'post' => array( 'fields' => array( 'taxonomy:category' => array( 'form' => false ) ) ) ) ) );

		$this->assertArrayNotHasKey( 'acf:' . $this->field, $this->form( $this->post_in( $this->events ) ) );
		$field = $this->form( $this->post_in( $this->news ) )[ 'acf:' . $this->field ];
		$this->assertSame( array(), $field['conditions'], 'In the category, the field simply shows.' );
		$this->assertArrayNotHasKey( 'acf:' . $this->field, array_column( $this->call( 'GET', '/collections/post' )->get_data()['fields'], null, 'id' ) );
	}

	public function test_other_rules_are_still_decided_by_acf(): void {
		acf_add_local_field_group(
			array(
				'key'      => 'group_pages_' . $this->name(),
				'title'    => 'Pages in news',
				'fields'   => array( array( 'key' => 'field_pages_' . $this->name(), 'name' => 'page_note', 'label' => 'Note', 'type' => 'text' ) ),
				'location' => array(
					array(
						array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ),
						array( 'param' => 'post_category', 'operator' => '==', 'value' => 'category:' . get_term( $this->news )->slug ),
					),
				),
			)
		);

		$this->assertArrayNotHasKey( 'acf:field_pages_' . $this->name(), $this->form( $this->post_in( $this->news ) ) );
	}

	public function test_uncategorized_counts_for_a_post_without_categories_as_in_acf(): void {
		acf_remove_local_field_group( $this->group );
		acf_add_local_field_group(
			array(
				'key'      => $this->group,
				'title'    => 'Uncategorized',
				'fields'   => array( array( 'key' => $this->field, 'name' => 'news_source', 'label' => 'Source', 'type' => 'text' ) ),
				'location' => array( array( array( 'param' => 'post_category', 'operator' => '==', 'value' => 'category:uncategorized' ) ) ),
			)
		);

		$field = $this->form( $this->post_in( $this->events ) )[ 'acf:' . $this->field ];
		$this->assertTrue( $this->shows( $field, array() ) );
		$this->assertTrue( $this->shows( $field, array( 1 ) ) );
		$this->assertFalse( $this->shows( $field, array( $this->events ) ) );
	}
}
