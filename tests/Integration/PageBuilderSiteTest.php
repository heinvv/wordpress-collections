<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Elementor;
use CollectionsDashboard\Role;

/** A site as agencies build them: Elementor pages, each with its own ACF group and the same field names. */
final class PageBuilderSiteTest extends RestTestCase {

	/** @var int[] */
	private array $pages = array();

	public function set_up(): void {
		parent::set_up();
		foreach ( array( 'home', 'about' ) as $name ) {
			// ACF remembers a group by its key for the whole run, so each test has its own.
			$name         .= '_' . $this->name();
			$page          = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => $name ) );
			$this->pages[] = $page;
			acf_add_local_field_group(
				array(
					'key'      => "group_$name",
					'title'    => $name,
					'fields'   => array(
						array( 'key' => "field_{$name}_title", 'name' => 'heading', 'label' => 'Heading', 'type' => 'text' ),
						array( 'key' => "field_{$name}_photo", 'name' => 'photo', 'label' => 'Photo', 'type' => 'image' ),
						array(
							'key'        => "field_{$name}_details",
							'name'       => 'details',
							'label'      => 'Details',
							'type'       => 'group',
							'sub_fields' => array( array( 'key' => "field_{$name}_street", 'name' => 'street', 'label' => 'Street', 'type' => 'text' ) ),
						),
					),
					'location' => array( array( array( 'param' => 'page', 'operator' => '==', 'value' => (string) $page ) ) ),
				)
			);
		}
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( 'group_home_' . $this->name() );
		acf_remove_local_field_group( 'group_about_' . $this->name() );
		parent::tear_down();
	}

	public function test_fields_with_the_same_name_share_one_column(): void {
		$columns = array_column( $this->call( 'GET', '/collections/page' )->get_data()['columns'], 'name' );
		$this->assertSame( array( 'heading' ), array_values( array_intersect( $columns, array( 'heading' ) ) ) );
	}

	public function test_setup_shows_the_form_of_one_page(): void {
		$this->person( 'administrator' );
		// The fields stay known for a request, and here for the run: this test's groups are new.
		do_action( 'added_post_meta', 0, $this->pages[0], 'test', '' );
		$name  = $this->name();
		$setup = $this->call( 'GET', '/admin/setup/page' )->get_data();
		$this->assertContains( "acf:field_home_{$name}_title", array_column( $setup['fields'], 'id' ), 'Setup lists the fields of every page.' );
		$this->assertContains( $this->pages[1], array_column( $setup['entries'], 'id' ) );

		$about = $this->call( 'GET', '/admin/setup/page/entries/' . $this->pages[1] )->get_data()['fields'];
		$this->assertContains( "acf:field_about_{$name}_title", $about );
		$this->assertNotContains( "acf:field_home_{$name}_title", $about, 'The group of another page is not on this one.' );
		$this->assertContains( 'core:post_title', $about );

		$post = self::factory()->post->create();
		$this->assertSame( 404, $this->call( 'GET', '/admin/setup/page/entries/' . $post )->get_status(), 'An entry of another collection.' );
	}

	public function test_setup_says_which_field_group_a_field_is_from_and_what_is_inside_it(): void {
		$this->person( 'administrator' );
		do_action( 'added_post_meta', 0, $this->pages[0], 'test', '' );
		$name   = $this->name();
		$fields = array_column( $this->call( 'GET', '/admin/setup/page' )->get_data()['fields'], null, 'id' );

		$heading = $fields[ "acf:field_home_{$name}_title" ];
		$this->assertSame( "home_$name", $heading['group'] );
		$this->assertSame( "Page is home_$name", $heading['where'], 'In the words of ACF: the group is for one page.' );
		$this->assertSame( '', $fields['core:post_title']['group'] );

		$details = $fields[ "acf:field_home_{$name}_details" ];
		$this->assertSame( array( array( 'label' => 'Street', 'type' => 'text' ) ), $details['subFields'] );
		$this->assertArrayNotHasKey( 'subFields', $heading );
	}

	public function test_the_list_shows_another_image_when_there_is_no_featured_image(): void {
		$photo = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		update_field( 'field_about_' . $this->name() . '_photo', $photo, $this->pages[1] );

		$images = array_column( $this->call( 'GET', '/collections/page/entries' )->get_data()['entries'], 'image', 'id' );
		$this->assertNull( $images[ $this->pages[0] ] );
		$this->assertStringContainsString( 'canola', (string) $images[ $this->pages[1] ] );
	}

	public function test_publishing_clears_the_html_that_elementor_keeps(): void {
		if ( ! Elementor::is_active() ) {
			$this->markTestSkipped( 'Elementor is not installed.' );
		}
		$route = '/items/entry/' . $this->pages[0];
		foreach ( $this->pages as $page ) {
			update_post_meta( $page, '_elementor_element_cache', '{}' );
		}
		$this->call( 'PUT', $route, array( 'values' => array( 'acf:field_home_' . $this->name() . '_title' => 'New' ) ) );
		$this->assertTrue( metadata_exists( 'post', $this->pages[0], '_elementor_element_cache' ), 'Saving changes nothing on the website.' );

		$this->person( 'administrator' );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->pages[0] ) ) ) );
		$this->assertSame( 'New', get_post_meta( $this->pages[0], 'heading', true ) );
		foreach ( $this->pages as $page ) {
			$this->assertFalse( metadata_exists( 'post', $page, '_elementor_element_cache' ) );
		}
	}

	public function test_settings_of_the_cookie_banner_are_no_content(): void {
		update_post_meta( $this->pages[0], 'cmplz_hide_cookiebanner', '' );
		$names = array_column( $this->call( 'GET', '/items/entry/' . $this->pages[0] )->get_data()['fields'], 'name' );
		$this->assertContains( 'heading', $names );
		$this->assertNotContains( 'cmplz_hide_cookiebanner', $names );
	}
}
