<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldTypes\MediaType;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Media;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

/**
 * "A wrong upload should not stay": files get their details, can be replaced in place,
 * and can be removed, but never while something still uses them.
 */
final class MediaTest extends RestTestCase {

	private int $image;

	public function set_up(): void {
		parent::set_up();
		$this->person( Role::NAME );
		$this->image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
	}

	private function media(): Media {
		return new Media( new Permissions( new FieldDetector( new Settings() ) ) );
	}

	public function test_title_caption_description_and_alt_text_can_be_changed(): void {
		$response = $this->call(
			'PUT',
			'/media/' . $this->image,
			array(
				'title'       => 'Field of canola',
				'caption'     => 'Spring <em>2026</em>',
				'description' => 'Yellow flowers <script>bad()</script>',
				'alt'         => 'A yellow field',
			)
		);

		$data = $response->get_data();
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Field of canola', $data['title'] );
		$this->assertSame( 'Spring <em>2026</em>', $data['caption'] );
		$this->assertStringNotContainsString( '<script>', $data['description'] );
		$this->assertSame( 'A yellow field', $data['alt'] );
	}

	public function test_an_unused_file_can_be_removed(): void {
		$this->assertSame( array(), $this->call( 'GET', '/media/' . $this->image . '/usage' )->get_data()['usedIn'] );

		$this->assertSame( 200, $this->call( 'DELETE', '/media/' . $this->image )->get_status() );
		$this->assertNull( get_post( $this->image ) );
	}

	public function test_a_featured_image_is_not_removed(): void {
		$post = self::factory()->post->create( array( 'post_title' => 'Spring news' ) );
		set_post_thumbnail( $post, $this->image );

		$used = $this->call( 'GET', '/media/' . $this->image . '/usage' )->get_data()['usedIn'];

		$this->assertSame( 'Spring news', $used[0]['title'] );
		$this->assertSame( 409, $this->call( 'DELETE', '/media/' . $this->image )->get_status() );
		$this->assertNotNull( get_post( $this->image ) );
	}

	public function test_a_file_in_text_is_not_removed(): void {
		self::factory()->post->create( array( 'post_content' => '<img class="wp-image-' . $this->image . '" src="x.jpg">' ) );

		$this->assertSame( 409, $this->call( 'DELETE', '/media/' . $this->image )->get_status() );
	}

	public function test_a_number_that_happens_to_match_does_not_count_as_use(): void {
		$post = self::factory()->post->create();
		update_post_meta( $post, 'reading_minutes', (string) $this->image );

		$this->assertSame( array(), $this->call( 'GET', '/media/' . $this->image . '/usage' )->get_data()['usedIn'] );
	}

	public function test_replacing_keeps_the_id_and_the_address(): void {
		$address = wp_get_attachment_url( $this->image );
		$copy    = wp_tempnam( 'replacement.jpg' );
		copy( DIR_TESTDATA . '/images/33772.jpg', $copy );

		$result = $this->media()->replace(
			$this->image,
			array(
				'name'     => 'replacement.jpg',
				'tmp_name' => $copy,
				'error'    => 0,
				'size'     => filesize( $copy ),
			),
			'wp_handle_sideload'
		);

		$this->assertIsArray( $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$this->assertSame( $this->image, $result['id'] );
		$this->assertSame( $address, wp_get_attachment_url( $this->image ) );
		$this->assertSame( filesize( DIR_TESTDATA . '/images/33772.jpg' ), $result['bytes'] );
	}

	public function test_an_image_is_not_replaced_by_a_document(): void {
		$copy = wp_tempnam( 'notes.txt' );
		file_put_contents( $copy, 'Not an image' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$result = $this->media()->replace( $this->image, array( 'name' => 'notes.txt', 'tmp_name' => $copy, 'error' => 0, 'size' => 12 ), 'wp_handle_sideload' );

		$this->assertWPError( $result );
	}

	public function test_a_contributor_cannot_remove_files(): void {
		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );
		get_user_by( 'id', $contributor )->add_cap( Role::ACCESS );
		wp_set_current_user( 0 );
		wp_set_current_user( $contributor );

		$this->assertSame( 403, $this->call( 'DELETE', '/media/' . $this->image )->get_status() );
	}

	public function test_a_file_outside_a_fields_limits_is_named(): void {
		$limits = \CollectionsDashboard\Sources\AcfSource::media_limits( array( 'min_width' => 5000, 'max_size' => 1 ) );

		$this->assertSame( array( 'minWidth' => 5000, 'maxSize' => MB_IN_BYTES ), $limits );
		$this->assertSame( 'At least 5000 pixels wide', MediaType::outside_limits( $limits, $this->image ) );
		$this->assertSame( '', MediaType::outside_limits( array( 'maxWidth' => 5000 ), $this->image ) );
	}

	public function test_a_file_knows_where_it_was_uploaded_to(): void {
		$post = self::factory()->post->create( array( 'post_title' => 'Spring news' ) );
		wp_update_post( array( 'ID' => $this->image, 'post_parent' => $post ) );

		$this->assertSame( 'Spring news', FieldValues::describe_media( $this->image )['uploadedTo']['title'] );
	}

	/** The names of the files the library lists with these filters. */
	private function listed( array $filters ): array {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/media' );
		$request->set_query_params( $filters );
		return array_column( rest_do_request( $request )->get_data()['files'], 'id' );
	}

	public function test_the_library_filters_by_type_month_entry_and_uploader(): void {
		$me       = get_current_user_id();
		$pdf      = self::factory()->attachment->create( array( 'post_mime_type' => 'application/pdf', 'post_title' => 'Price list', 'file' => 'prices.pdf', 'post_date' => '2025-03-10 10:00:00', 'post_author' => $me ) );
		$someone  = self::factory()->user->create();
		$video    = self::factory()->attachment->create( array( 'post_mime_type' => 'video/mp4', 'post_title' => 'Tour', 'file' => 'tour.mp4', 'post_author' => $someone ) );
		$post     = self::factory()->post->create();
		wp_update_post( array( 'ID' => $video, 'post_parent' => $post ) );
		wp_update_post( array( 'ID' => $this->image, 'post_author' => $someone ) );

		$this->assertSame( array( $pdf ), $this->listed( array( 'kind' => 'document' ) ) );
		$this->assertSame( array( $video ), $this->listed( array( 'kind' => 'video' ) ) );
		$this->assertSame( array( $pdf ), $this->listed( array( 'month' => '2025-03' ) ) );
		$this->assertNotContains( $video, $this->listed( array( 'unattached' => '1' ) ), 'A file uploaded to an entry.' );
		$this->assertSame( array( $pdf ), $this->listed( array( 'mine' => '1' ) ) );

		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/media' );
		$this->assertContains( '2025-03', rest_do_request( $request )->get_data()['months'] );
	}

	public function test_a_file_knows_who_uploaded_it_and_its_type(): void {
		$someone = self::factory()->user->create( array( 'display_name' => 'Rita Writer' ) );
		wp_update_post( array( 'ID' => $this->image, 'post_author' => $someone ) );

		$described = FieldValues::describe_media( $this->image );
		$this->assertSame( 'Rita Writer', $described['uploadedBy'] );
		$this->assertSame( 'image/jpeg', $described['mime'] );
	}

	public function test_several_files_are_removed_at_once_but_used_ones_stay(): void {
		$unused = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/test-image.png' );
		$post   = self::factory()->post->create( array( 'post_title' => 'Spring news' ) );
		set_post_thumbnail( $post, $this->image );

		$result = $this->call( 'POST', '/media/remove', array( 'ids' => array( $this->image, $unused ) ) )->get_data();

		$this->assertSame( array( $unused ), $result['removed'] );
		$this->assertSame( $this->image, $result['kept'][0]['id'] );
		$this->assertStringContainsString( 'still used', $result['kept'][0]['reason'] );
		$this->assertNotNull( get_post( $this->image ) );
		$this->assertNull( get_post( $unused ) );
	}

	public function test_a_file_in_a_change_that_is_not_published_yet_is_not_removed(): void {
		$post = self::factory()->post->create( array( 'post_title' => 'Spring news' ) );
		( new \CollectionsDashboard\StagedChanges() )->set( 'entry', (string) $post, array( 'core:featured_image' => $this->image ), array( 'core:featured_image' => null ) );

		$used = $this->call( 'GET', '/media/' . $this->image . '/usage' )->get_data()['usedIn'];
		$this->assertSame( array( $post ), array_column( $used, 'id' ) );
		$this->assertTrue( $used[0]['waiting'] );
		$this->assertSame( 409, $this->call( 'DELETE', '/media/' . $this->image )->get_status() );
	}

	public function test_a_number_in_a_waiting_change_is_not_a_file(): void {
		$post = self::factory()->post->create();
		( new \CollectionsDashboard\StagedChanges() )->set( 'entry', (string) $post, array( 'core:post_title' => (string) $this->image ), array() );

		$this->assertSame( array(), $this->call( 'GET', '/media/' . $this->image . '/usage' )->get_data()['usedIn'] );
	}

	public function test_a_file_inside_a_row_of_a_repeater_is_found(): void {
		$repeater = array(
			'type'      => 'repeater',
			'subFields' => array(
				array( 'key' => 'field_caption', 'type' => 'text' ),
				array( 'key' => 'field_photo', 'type' => 'image' ),
			),
		);
		$rows     = array( array( 'field_caption' => 'One', 'field_photo' => 7 ), array( 'field_caption' => '42', 'field_photo' => 42 ) );

		$this->assertTrue( Media::holds( $repeater, $rows, 42 ) );
		$this->assertFalse( Media::holds( $repeater, array( array( 'field_caption' => '42' ) ), 42 ), 'A caption that happens to be the number.' );
		$this->assertTrue( Media::holds( array( 'type' => 'gallery' ), array( 3, '42' ), 42 ) );
		$this->assertTrue( Media::holds( array( 'type' => 'wysiwyg' ), '<img class="wp-image-42" src="x">', 42 ) );
	}
}
