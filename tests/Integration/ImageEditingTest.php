<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Role;

final class ImageEditingTest extends RestTestCase {

	private int $image;

	public function set_up(): void {
		parent::set_up();
		$this->person( Role::NAME );
		$red_left_half_blue_right_half = imagecreatetruecolor( 40, 20 );
		imagefilledrectangle( $red_left_half_blue_right_half, 0, 0, 19, 19, imagecolorallocate( $red_left_half_blue_right_half, 255, 0, 0 ) );
		imagefilledrectangle( $red_left_half_blue_right_half, 20, 0, 39, 19, imagecolorallocate( $red_left_half_blue_right_half, 0, 0, 255 ) );
		$path = get_temp_dir() . 'halves.png';
		imagepng( $red_left_half_blue_right_half, $path );
		$this->image = self::factory()->attachment->create_upload_object( $path );
	}

	private function current_colour_red_or_blue_at( int $x, int $y ): string {
		$image = imagecreatefromstring( (string) file_get_contents( get_attached_file( $this->image ) ) );
		$rgb   = imagecolorat( $image, $x, $y );
		return ( $rgb >> 16 & 0xFF ) > ( $rgb & 0xFF ) ? 'red' : 'blue';
	}

	private function edit( array $edit ): array {
		$response = $this->call( 'POST', '/media/' . $this->image . '/edit', $edit );
		$this->assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		return $response->get_data();
	}

	public function test_turning_clockwise_puts_the_left_on_top(): void {
		$file = $this->edit( array( 'rotate' => 90 ) );

		$this->assertSame( array( 20, 40 ), array( $file['width'], $file['height'] ) );
		$this->assertSame( 'red', $this->current_colour_red_or_blue_at( 10, 5 ) );
		$this->assertSame( 'blue', $this->current_colour_red_or_blue_at( 10, 35 ) );
	}

	public function test_flipping_mirrors_left_and_right(): void {
		$this->edit( array( 'flipH' => true ) );

		$this->assertSame( 'blue', $this->current_colour_red_or_blue_at( 5, 10 ) );
	}

	public function test_cropping_keeps_a_part_and_scaling_makes_it_smaller(): void {
		$file = $this->edit(
			array(
				'crop'  => array( 'x' => 0.5, 'y' => 0, 'width' => 0.5, 'height' => 1 ),
				'width' => 10,
			)
		);

		$this->assertSame( array( 10, 10 ), array( $file['width'], $file['height'] ) );
		$this->assertSame( 'blue', $this->current_colour_red_or_blue_at( 2, 2 ) );
	}

	public function test_the_original_comes_back_and_the_id_stays(): void {
		$before = get_attached_file( $this->image );
		$file   = $this->edit( array( 'rotate' => 180 ) );
		$this->assertSame( $this->image, $file['id'] );
		$this->assertTrue( $file['hasOriginal'] );
		$this->assertNotSame( $before, get_attached_file( $this->image ), 'The edit is a new file, as in WordPress.' );
		$this->edit( array( 'rotate' => 90 ) );

		$restored = $this->call( 'POST', '/media/' . $this->image . '/restore' )->get_data();

		$this->assertSame( $before, get_attached_file( $this->image ), 'The first original, not the edit before.' );
		$this->assertSame( array( 40, 20 ), array( $restored['width'], $restored['height'] ) );
		$this->assertFalse( $restored['hasOriginal'] );
		$this->assertSame( 'red', $this->current_colour_red_or_blue_at( 5, 10 ) );
	}

	public function test_a_contributor_cannot_edit_images_of_others(): void {
		$this->person( 'contributor' );

		$this->assertSame( 403, $this->call( 'POST', '/media/' . $this->image . '/edit', array( 'rotate' => 90 ) )->get_status() );
	}

	public function test_an_empty_frame_is_refused(): void {
		$response = $this->call( 'POST', '/media/' . $this->image . '/edit', array( 'crop' => array( 'x' => 0.2, 'y' => 0.2, 'width' => 0, 'height' => 0.5 ) ) );

		$this->assertSame( 422, $response->get_status() );
		$this->assertFalse( FieldValues::describe_media( $this->image )['hasOriginal'] );
	}
}
