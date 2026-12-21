<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

/**
 * The plugin's work as WordPress abilities: same rules as the app, nothing goes live by accident.
 */
final class AbilitiesTest extends RestTestCase {

	private int $post;

	public function set_up(): void {
		parent::set_up();
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'This WordPress has no Abilities API.' );
		}
		$this->post = self::factory()->post->create(
			array(
				'post_title'  => 'Live title',
				'post_status' => 'publish',
			)
		);
	}

	private function run_ability( string $name, ?array $input = null ): mixed {
		$ability = wp_get_ability( 'collections-dashboard/' . $name );
		$this->assertNotNull( $ability, $name . ' is not registered' );
		return $ability->execute( $input );
	}

	public function test_the_abilities_are_registered_with_their_annotations(): void {
		$names = array_map( static fn( \WP_Ability $ability ) => $ability->get_name(), wp_get_abilities() );
		foreach ( array( 'list-collections', 'get-fields', 'list-entries', 'get-entry', 'save-entry', 'create-entry', 'list-changes', 'publish-changes', 'discard-changes' ) as $name ) {
			$this->assertContains( 'collections-dashboard/' . $name, $names );
		}
		$this->assertTrue( wp_get_ability( 'collections-dashboard/get-entry' )->get_meta()['annotations']['readonly'] );
		$this->assertTrue( wp_get_ability( 'collections-dashboard/publish-changes' )->get_meta()['annotations']['destructive'] );
	}

	public function test_people_without_access_cannot_use_them(): void {
		$this->person( 'subscriber' );
		$result = $this->run_ability( 'list-collections' );
		$this->assertWPError( $result );
	}

	public function test_saving_waits_until_publishing(): void {
		$this->person( Role::NAME );

		$fields = array_column( $this->run_ability( 'get-fields', array( 'collection' => 'post' ) )['fields'], null, 'id' );
		$this->assertTrue( $fields['core:post_title']['required'] );

		$saved = $this->run_ability(
			'save-entry',
			array(
				'id'     => (string) $this->post,
				'values' => array( 'core:post_title' => 'From an assistant' ),
			)
		);
		$this->assertSame( 'From an assistant', $saved['values']->{'core:post_title'} );
		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertCount( 1, $this->run_ability( 'list-changes' )['changes'] );

		$published = $this->run_ability( 'publish-changes', array( 'items' => array( array( 'id' => (string) $this->post ) ) ) );
		$this->assertSame( 'published', $published['results'][0]['status'] );
		$this->assertSame( 'From an assistant', get_post( $this->post )->post_title );
	}

	public function test_problems_come_back_per_field(): void {
		$this->person( Role::NAME );
		$result = $this->run_ability(
			'save-entry',
			array(
				'id'     => (string) $this->post,
				'values' => array( 'core:post_title' => '' ),
			)
		);
		$this->assertWPError( $result );
		$this->assertArrayHasKey( 'core:post_title', $result->get_error_data()['fields'] );
	}

	public function test_a_new_entry_stays_off_the_website(): void {
		$this->person( Role::NAME );
		$created = $this->run_ability(
			'create-entry',
			array(
				'collection' => 'post',
				'values'     => array( 'core:post_title' => 'New from an assistant' ),
			)
		);
		$this->assertSame( 'draft', get_post_status( (int) $created['id'] ) );
		$this->assertSame( 'new', $created['state'] );

		$this->run_ability( 'discard-changes', array( 'id' => (string) $created['id'] ) );
		$this->assertSame( 'trash', get_post_status( (int) $created['id'] ) );
	}

	public function test_collections_that_are_off_are_not_reachable(): void {
		$this->person( Role::NAME );
		$this->assertWPError( $this->run_ability( 'list-entries', array( 'collection' => 'nav_menu_item' ) ) );
		$this->assertWPError( $this->run_ability( 'get-entry', array( 'id' => '999999' ) ) );
	}

	public function test_they_run_over_the_rest_api(): void {
		$this->person( Role::NAME );
		$response = rest_do_request( new \WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/collections-dashboard/list-collections/run' ) );
		$this->assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		$this->assertContains( 'post', array_column( $response->get_data()['collections'], 'name' ) );
	}
}
