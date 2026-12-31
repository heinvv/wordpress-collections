<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\MediaFolders\Folders;
use CollectionsDashboard\MediaFolders\TableFolders;
use CollectionsDashboard\Role;

final class MediaFoldersTest extends RestTestCase {

	private int $first;

	private int $second;

	public function set_up(): void {
		parent::set_up();
		$this->person( Role::NAME );
		$this->first  = self::factory()->attachment->create( array( 'post_mime_type' => 'image/png', 'file' => 'first.png' ) );
		$this->second = self::factory()->attachment->create( array( 'post_mime_type' => 'image/png', 'file' => 'second.png' ) );
	}

	public function tear_down(): void {
		global $wpdb;
		unregister_taxonomy( 'happyfiles_category' );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}fbv, {$wpdb->prefix}fbv_attachment_folder" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		parent::tear_down();
	}

	private function library( array $filters = array() ): array {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/media' );
		$request->set_query_params( $filters );
		return rest_do_request( $request )->get_data();
	}

	public function test_without_a_folder_plugin_there_are_no_folders(): void {
		$this->assertSame( array(), $this->library()['folders'] );
		$this->assertSame( 404, $this->call( 'POST', '/media/folder', array( 'ids' => array( $this->first ), 'folder' => 1 ) )->get_status() );
	}

	public function test_folders_kept_as_terms_are_listed_filtered_and_moved_to(): void {
		register_taxonomy( 'happyfiles_category', 'attachment', array( 'hierarchical' => true ) );
		$photos = self::factory()->term->create( array( 'taxonomy' => 'happyfiles_category', 'name' => 'Photos' ) );
		$summer = self::factory()->term->create( array( 'taxonomy' => 'happyfiles_category', 'name' => 'Summer', 'parent' => $photos ) );

		$folders = $this->library()['folders'];
		$this->assertSame( array( 'Photos', 'Summer' ), array_column( $folders, 'name' ) );
		$this->assertSame( array( 0, 1 ), array_column( $folders, 'depth' ), 'Summer is inside Photos.' );

		$this->assertSame( array( $this->first ), $this->call( 'POST', '/media/folder', array( 'ids' => array( $this->first ), 'folder' => $summer ) )->get_data()['moved'] );
		$this->assertSame( array( $this->first ), array_column( $this->library( array( 'folder' => $photos ) )['files'], 'id' ), 'A folder shows the files of its subfolders too.' );
		$this->assertSame( array(), array_column( $this->library( array( 'folder' => $photos, 'search' => 'second' ) )['files'], 'id' ) );
	}

	public function test_filebird_folders_in_its_own_tables(): void {
		global $wpdb;
		if ( ! defined( 'NJFB_VERSION' ) ) {
			define( 'NJFB_VERSION', 'test' );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}fbv ( id bigint NOT NULL AUTO_INCREMENT, name varchar(250) NOT NULL, parent int NOT NULL DEFAULT 0, created_by int DEFAULT 0, PRIMARY KEY (id) )" );
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}fbv_attachment_folder ( folder_id int NOT NULL, attachment_id bigint NOT NULL )" );
		// phpcs:enable
		$wpdb->insert( $wpdb->prefix . 'fbv', array( 'name' => 'Logos' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$logos = (int) $wpdb->insert_id;

		$folders = new Folders();
		$this->assertInstanceOf( TableFolders::class, $folders->source() );
		$this->assertSame( array( 'Logos' ), array_column( $folders->all(), 'name' ) );

		$folders->move( array( $this->second ), $logos );
		$folders->move( array( $this->second ), $logos );
		$this->assertSame( array( $this->second ), array_column( ( new \CollectionsDashboard\MediaLibrary( $folders ) )->find( array( 'folder' => $logos ) )['files'], 'id' ) );
		$this->assertSame( '1', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fbv_attachment_folder" ), 'Once, not twice.' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public function test_filebird_shows_the_folders_it_would_show_itself(): void {
		global $wpdb;
		if ( ! defined( 'NJFB_VERSION' ) ) {
			define( 'NJFB_VERSION', 'test' );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}fbv ( id bigint NOT NULL AUTO_INCREMENT, name varchar(250) NOT NULL, parent int NOT NULL DEFAULT 0, created_by int DEFAULT 0, PRIMARY KEY (id) )" );
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}fbv_attachment_folder ( folder_id int NOT NULL, attachment_id bigint NOT NULL )" );
		// phpcs:enable
		$wpdb->insert( $wpdb->prefix . 'fbv', array( 'name' => 'Shared' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( $wpdb->prefix . 'fbv', array( 'name' => 'Mine', 'created_by' => get_current_user_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$this->assertSame( array( 'Shared' ), array_column( ( new Folders() )->all(), 'name' ), 'By default FileBird shows the shared folders.' );

		$each_person_has_their_own_folders = static fn() => get_current_user_id();
		add_filter( 'fbv_folder_created_by', $each_person_has_their_own_folders );
		$this->assertSame( array( 'Mine' ), array_column( ( new Folders() )->all(), 'name' ) );
		remove_filter( 'fbv_folder_created_by', $each_person_has_their_own_folders );
	}
}
