<?php

namespace CollectionsDashboard\Tests\Integration;

final class SetupEntrySearchTest extends RestTestCase {

	public function test_setup_finds_entries_by_their_title_only_to_show_the_form_of_one(): void {
		$this->person( 'administrator' );
		$spring = self::factory()->post->create( array( 'post_title' => 'Spring menu' ) );
		self::factory()->post->create( array( 'post_title' => 'Winter menu', 'post_content' => 'Better than the spring menu' ) );
		$draft = self::factory()->post->create( array( 'post_title' => 'Spring drinks', 'post_status' => 'draft' ) );

		$found = $this->call( 'GET', '/admin/setup/post/entries', array( 'search' => 'spring' ) )->get_data();

		$this->assertEqualsCanonicalizing( array( $spring, $draft ), array_column( $found, 'id' ) );
		$this->assertContains( 'Spring menu', array_column( $found, 'title' ) );
	}

	public function test_setup_finds_no_entries_of_an_options_page_or_for_editors(): void {
		$this->person( 'administrator' );
		$this->assertSame( 404, $this->call( 'GET', '/admin/setup/not_a_type/entries' )->get_status() );

		$this->person( 'editor' );
		$this->assertSame( 403, $this->call( 'GET', '/admin/setup/post/entries' )->get_status() );
	}
}
