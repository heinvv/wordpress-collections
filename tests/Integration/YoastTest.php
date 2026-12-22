<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

/**
 * The SEO tab: Yoast SEO's fields, there as soon as Yoast is active. The fields that can take a
 * page out of search engines wait until an admin turns them on.
 */
final class YoastTest extends RestTestCase {

	private int $page;

	public function set_up(): void {
		parent::set_up();
		if ( ! defined( 'WPSEO_VERSION' ) ) {
			$this->markTestSkipped( 'Yoast SEO is not installed.' );
		}
		$this->page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About',
				'post_status' => 'publish',
			)
		);
	}

	/** Turns single fields on or the whole tab off, as an admin does in Setup. */
	private static function choose( array $fields_on = array(), ?bool $seo = null ): void {
		( new Settings() )->save_collection( 'page', true, array_fill_keys( $fields_on, array( 'form' => true ) ), array(), $seo );
	}

	private function detail(): array {
		return $this->call( 'GET', '/items/entry/' . $this->page )->get_data();
	}

	private function publish( array $values ): void {
		$saved = $this->call( 'PUT', '/items/entry/' . $this->page, array( 'values' => $values ) );
		$this->assertSame( 200, $saved->get_status(), (string) wp_json_encode( $saved->get_data() ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->page ) ) ) );
	}

	public function test_the_seo_tab_is_there_as_soon_as_yoast_is_active(): void {
		$this->person( Role::NAME );

		$fields = array_column( $this->detail()['fields'], null, 'id' );

		$this->assertSame( 'seo', $fields['yoast:title']['tab'] );
		$this->assertArrayHasKey( 'yoast:metadesc', $fields );
		$this->assertArrayHasKey( 'yoast:focuskw', $fields );
		$this->assertStringContainsString( '%%title%%', $fields['yoast:title']['preview']['titleTemplate'] );
	}

	public function test_fields_that_can_take_a_page_out_of_search_engines_wait_for_an_admin(): void {
		$this->person( Role::NAME );
		$ids = array_column( $this->detail()['fields'], 'id' );
		foreach ( array( 'yoast:meta-robots-noindex', 'yoast:meta-robots-nofollow', 'yoast:canonical' ) as $id ) {
			$this->assertNotContains( $id, $ids );
		}

		self::choose( array( 'yoast:meta-robots-noindex' ) );

		$this->assertContains( 'yoast:meta-robots-noindex', array_column( $this->detail()['fields'], 'id' ) );
	}

	public function test_an_admin_can_turn_the_tab_off(): void {
		self::choose( array(), false );
		$this->person( Role::NAME );

		$this->assertSame( array(), array_values( array_filter( array_column( $this->detail()['fields'], 'tab' ) ) ) );
	}

	public function test_publishing_writes_yoast_meta(): void {
		self::choose( array( 'yoast:meta-robots-noindex' ) );
		$this->person( Role::NAME );

		$this->publish(
			array(
				'yoast:title'                => 'About us %%sep%% %%sitename%%',
				'yoast:metadesc'             => 'Who we are.',
				'yoast:focuskw'              => 'studio',
				'yoast:meta-robots-noindex'  => '1',
				'yoast:is_cornerstone'       => true,
			)
		);

		$this->assertSame( 'About us %%sep%% %%sitename%%', get_post_meta( $this->page, '_yoast_wpseo_title', true ) );
		$this->assertSame( 'Who we are.', get_post_meta( $this->page, '_yoast_wpseo_metadesc', true ) );
		$this->assertSame( 'studio', get_post_meta( $this->page, '_yoast_wpseo_focuskw', true ) );
		$this->assertSame( '1', get_post_meta( $this->page, '_yoast_wpseo_meta-robots-noindex', true ) );
		$this->assertSame( '1', get_post_meta( $this->page, '_yoast_wpseo_is_cornerstone', true ) );

		$this->publish( array( 'yoast:meta-robots-noindex' => '0' ) );
		$this->assertSame( '', get_post_meta( $this->page, '_yoast_wpseo_meta-robots-noindex', true ), 'As the collection: no meta, as Yoast does.' );
	}

	public function test_the_social_image_keeps_its_address_too(): void {
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->publish( array( 'yoast:opengraph-image-id' => $image ) );

		$this->assertSame( (string) $image, get_post_meta( $this->page, '_yoast_wpseo_opengraph-image-id', true ) );
		$this->assertSame( wp_get_attachment_url( $image ), get_post_meta( $this->page, '_yoast_wpseo_opengraph-image', true ) );
	}

	public function test_setup_shows_the_seo_fields_on_their_tab(): void {
		$this->person( 'administrator' );

		$setup = $this->call( 'GET', '/admin/setup/page' )->get_data();
		$this->assertTrue( $setup['seo'] );
		$fields = array_column( $setup['fields'], null, 'id' );
		$this->assertSame( 'seo', $fields['yoast:title']['place'] );
		$this->assertTrue( $fields['yoast:title']['inForm'] );
		$this->assertFalse( $fields['yoast:canonical']['inForm'] );

		$sent = array_map(
			static fn( array $field ) => array(
				'id'    => $field['id'],
				'form'  => $field['inForm'] || 'yoast:canonical' === $field['id'],
				'place' => $field['place'],
			),
			$setup['fields']
		);
		$this->call( 'PUT', '/admin/setup/page', array( 'enabled' => true, 'fields' => $sent ) );

		$fields = array_column( $this->call( 'GET', '/admin/setup/page' )->get_data()['fields'], null, 'id' );
		$this->assertTrue( $fields['yoast:canonical']['inForm'] );
		$this->assertSame( 'seo', $fields['yoast:canonical']['place'], 'It stays on its tab.' );
		$this->assertTrue( ( new Settings() )->has_seo_tab( 'page' ), 'Saving without the switch keeps the tab.' );

		$this->call( 'PUT', '/admin/setup/page', array( 'enabled' => true, 'seo' => false, 'fields' => $sent ) );
		$this->assertFalse( ( new Settings() )->has_seo_tab( 'page' ) );
	}

	public function test_no_switch_where_yoast_has_no_box(): void {
		\WPSEO_Options::set( 'display-metabox-pt-page', false );
		$this->person( 'administrator' );

		$this->assertNull( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
	}
}
