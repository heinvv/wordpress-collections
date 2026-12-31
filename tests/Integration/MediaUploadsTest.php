<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class MediaUploadsTest extends RestTestCase {

	public function tear_down(): void {
		unset( $_FILES['file'] );
		parent::tear_down();
	}

	private static function sent_file( string $source = 'canola.jpg', int $error = UPLOAD_ERR_OK ): array {
		$copy = wp_tempnam( $source );
		copy( DIR_TESTDATA . '/images/' . $source, $copy );
		return array(
			'name'     => $source,
			'type'     => 'image/jpeg',
			'tmp_name' => $copy,
			'error'    => $error,
			'size'     => filesize( $copy ),
		);
	}

	private function send( string $route, ?array $file, array $params = array() ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', self::ROUTES . $route );
		$request->set_body_params( $params );
		if ( null !== $file ) {
			$_FILES['file'] = $file;
			$request->set_file_params( array( 'file' => $file ) );
		}
		return rest_do_request( $request );
	}

	public function test_an_upload_needs_a_file_that_arrived_whole(): void {
		$this->person( Role::NAME );

		$this->assertSame( 'No file arrived. It may be too large for this site.', $this->send( '/media', null )->get_data()['message'] );
		$this->assertStringStartsWith( 'This file is too large. The most this site accepts is ', $this->send( '/media', self::sent_file( 'canola.jpg', UPLOAD_ERR_INI_SIZE ) )->get_data()['message'] );
	}

	public function test_a_file_that_wordpress_refuses_is_not_uploaded(): void {
		$this->person( Role::NAME );
		add_filter( 'wp_handle_upload_prefilter', static fn( array $file ) => array( 'error' => 'Files like this are not allowed.' ) + $file );

		$answer = $this->send( '/media', self::sent_file() );

		$this->assertSame( 422, $answer->get_status() );
		$this->assertSame( 'Files like this are not allowed.', $answer->get_data()['message'] );
	}

	public function test_someone_who_may_not_upload_cannot(): void {
		$this->person( 'contributor' );
		wp_get_current_user()->add_cap( Role::ACCESS );

		$this->assertSame( 403, $this->send( '/media', self::sent_file() )->get_status() );
	}

	public function test_a_file_is_replaced_through_its_route_only_when_one_arrived(): void {
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->assertSame( 422, $this->send( '/media/' . $image . '/file', null )->get_status() );
		$this->assertSame( 422, $this->send( '/media/' . $image . '/file', self::sent_file( 'canola.jpg', UPLOAD_ERR_PARTIAL ) )->get_status() );
	}

	public function test_where_a_file_is_used_is_only_asked_of_files(): void {
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$post  = self::factory()->post->create( array( 'post_title' => 'With a picture' ) );
		set_post_thumbnail( $post, $image );

		$this->assertContains( 'With a picture', array_column( $this->call( 'GET', '/media/' . $image . '/usage' )->get_data()['usedIn'], 'title' ) );
		$this->assertSame( 404, $this->call( 'GET', '/media/' . $post . '/usage' )->get_status() );
	}

	public function test_an_edited_image_can_be_restored_through_its_route(): void {
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$this->call( 'POST', '/media/' . $image . '/edit', array( 'rotate' => 90 ) );

		$this->assertSame( 200, $this->call( 'POST', '/media/' . $image . '/restore' )->get_status() );
	}

	public function test_only_files_get_new_details_or_a_new_file(): void {
		$this->person( Role::NAME );
		$post = self::factory()->post->create();

		$this->assertSame( 404, $this->call( 'PUT', '/media/' . $post, array( 'title' => 'Not a file' ) )->get_status() );
		$this->assertSame( 404, $this->send( '/media/' . $post . '/file', self::sent_file() )->get_status() );
	}

	public function test_a_file_is_not_replaced_by_a_kind_of_file_the_site_does_not_allow(): void {
		$this->person( Role::NAME );
		$image  = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$script = self::sent_file();
		$script['name'] = 'run.exe';

		$this->assertSame( 'This kind of file is not allowed on this site.', $this->send( '/media/' . $image . '/file', $script )->get_data()['message'] );
	}

	public function test_a_replacement_that_wordpress_refuses_to_move_says_why(): void {
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->assertSame( 'Specified file failed upload test.', $this->send( '/media/' . $image . '/file', self::sent_file( '33772.jpg' ) )->get_data()['message'] );
	}

	public function test_someone_who_may_not_edit_a_file_of_another_cannot_change_it(): void {
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$this->person( 'contributor' );
		wp_get_current_user()->add_cap( Role::ACCESS );

		$this->assertSame( 403, $this->call( 'PUT', '/media/' . $image, array( 'title' => 'Mine now' ) )->get_status() );
		$this->assertSame( 403, $this->call( 'DELETE', '/media/' . $image )->get_status() );
	}
}
