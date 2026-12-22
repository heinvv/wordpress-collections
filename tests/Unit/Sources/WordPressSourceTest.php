<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( WordPressSource::class )]
#[CoversClass( FieldSources::class )]
final class WordPressSourceTest extends TestCase {

	public function test_it_offers_the_fields_a_post_type_supports(): void {
		Functions\when( 'post_type_supports' )->alias( static fn( string $post_type, string $feature ) => in_array( $feature, array( 'title', 'thumbnail' ), true ) );
		self::stub_post_type( hierarchical: false, viewable: false, templates: array() );

		$fields = ( new WordPressSource() )->fields( 'product' );

		$this->assertSame( array( 'core:post_title', 'core:featured_image', 'core:post_status', 'core:post_date' ), array_column( $fields, 'id' ) );
		$this->assertSame( array( 'wordpress' ), array_unique( array_column( $fields, 'source' ) ) );
		$this->assertTrue( $fields[0]['required'] );
	}

	public function test_a_page_gets_the_settings_of_the_wordpress_side_panel(): void {
		Functions\when( 'post_type_supports' )->alias( static fn( string $post_type, string $feature ) => in_array( $feature, array( 'title', 'page-attributes', 'comments' ), true ) );
		self::stub_post_type( hierarchical: true, viewable: true, templates: array( 'wide.php' => 'Wide' ) );

		$fields = array_column( ( new WordPressSource() )->fields( 'page' ), null, 'id' );

		$this->assertSame( array( 'core:post_title', 'core:post_status', 'core:post_date', 'core:post_parent', 'core:menu_order', 'core:page_template', 'core:post_name', 'core:comment_status' ), array_keys( $fields ) );
		$this->assertSame( 'core:post_parent:page', $fields['core:post_parent']['key'], 'The key says which collection, so choices come from the right one.' );
		$this->assertSame( array( 'page' ), $fields['core:post_parent']['postTypes'] );
		$this->assertSame( array( 'default', 'wide.php' ), array_column( $fields['core:page_template']['choices'], 'value' ) );
		$this->assertFalse( $fields['core:post_name']['shownByDefault'] );
		$this->assertSame( array( 'aside' ), array_unique( array_column( array_slice( $fields, 2 ), 'placement' ) ) );
	}

	public function test_only_a_private_entry_offers_private(): void {
		Functions\when( 'post_type_supports' )->justReturn( false );
		self::stub_post_type( hierarchical: false, viewable: false, templates: array() );
		Functions\when( 'get_post' )->justReturn( null );
		Functions\when( 'get_post_status' )->alias( static fn( int $id ) => 7 === $id ? 'private' : 'publish' );
		$choices = static fn( int $post_id ) => array_column( array_column( ( new WordPressSource() )->fields( 'thing', $post_id ), null, 'id' )['core:post_status']['choices'], 'value' );

		$this->assertSame( array( 'publish', 'draft', 'private' ), $choices( 7 ) );
		$this->assertSame( array( 'publish', 'draft' ), $choices( 8 ) );
	}

	public function test_scheduled_reads_as_visible_and_private_as_private(): void {
		$status = 'future';
		Functions\when( 'get_post_field' )->alias( static function () use ( &$status ) {
			return $status;
		} );
		$source = new WordPressSource();

		$this->assertSame( 'publish', $source->read( array( 'name' => 'post_status' ), 7 ) );
		$status = 'private';
		$this->assertSame( 'private', $source->read( array( 'name' => 'post_status' ), 7 ) );
		$status = 'pending';
		$this->assertSame( 'draft', $source->read( array( 'name' => 'post_status' ), 7 ) );
	}

	public function test_a_draft_without_a_date_has_no_publish_date(): void {
		Functions\when( 'get_post_field' )->alias( static fn( string $name ) => 'post_date_gmt' === $name ? '0000-00-00 00:00:00' : '2026-12-22 10:00:00' );

		$this->assertNull( ( new WordPressSource() )->read( array( 'name' => 'post_date' ), 7 ) );
	}

	public function test_values_become_what_wp_update_post_takes(): void {
		Functions\when( 'get_gmt_from_date' )->justReturn( '2027-01-05 08:00:00' );

		$values = WordPressSource::post_values(
			array(
				'post_title'     => 'Home',
				'post_excerpt'   => null,
				'post_parent'    => null,
				'menu_order'     => '3',
				'comment_status' => false,
				'post_date'      => '2027-01-05 09:00:00',
			)
		);

		$this->assertSame(
			array(
				'post_title'     => 'Home',
				'post_excerpt'   => '',
				'post_parent'    => 0,
				'menu_order'     => 3,
				'comment_status' => 'closed',
				'post_date'      => '2027-01-05 09:00:00',
				'post_date_gmt'  => '2027-01-05 08:00:00',
				'edit_date'      => true,
			),
			$values
		);
	}

	private static function stub_post_type( bool $hierarchical, bool $viewable, array $templates ): void {
		Functions\when( 'is_post_type_hierarchical' )->justReturn( $hierarchical );
		Functions\when( 'is_post_type_viewable' )->justReturn( $viewable );
		$theme = \Mockery::mock();
		$theme->allows( 'get_page_templates' )->andReturn( $templates );
		Functions\when( 'wp_get_theme' )->justReturn( $theme );
		Functions\when( 'wp_strip_all_tags' )->returnArg();
	}

	public function test_writing_the_featured_image_sets_or_removes_it(): void {
		Functions\expect( 'set_post_thumbnail' )->once()->with( 7, 12 );
		Functions\expect( 'delete_post_thumbnail' )->once()->with( 7 );
		$source = new WordPressSource();

		$source->write( array( 'name' => '_thumbnail_id' ), 7, 12 );
		$source->write( array( 'name' => '_thumbnail_id' ), 7, null );
	}

	public function test_add_ons_are_asked_once_for_their_sources(): void {
		Functions\expect( 'do_action' )->once()->with( 'wpcollections_register_field_sources', \Mockery::type( FieldSources::class ) );
		$sources = new FieldSources( new WordPressSource() );

		$this->assertSame( array( 'wordpress' ), array_keys( $sources->all() ) );
		$this->assertInstanceOf( WordPressSource::class, $sources->get( 'wordpress' ) );
		$this->assertNull( $sources->get( 'acf' ) );
	}
}
