<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

/**
 * The SEO tab: Yoast SEO's fields, off until an admin turns the tab on in Setup.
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

	private static function turn_on( string $collection = 'page' ): void {
		( new Settings() )->save_collection( $collection, true, array(), array(), true );
	}

	private function detail(): array {
		return $this->call( 'GET', '/items/entry/' . $this->page )->get_data();
	}

	private function publish( array $values ): void {
		$saved = $this->call( 'PUT', '/items/entry/' . $this->page, array( 'values' => $values ) );
		$this->assertSame( 200, $saved->get_status(), (string) wp_json_encode( $saved->get_data() ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->page ) ) ) );
	}

	public function test_the_seo_fields_are_off_until_the_tab_is_turned_on(): void {
		$this->person( Role::NAME );
		$this->assertSame( array(), array_values( array_filter( array_column( $this->detail()['fields'], 'tab' ) ) ) );

		self::turn_on();

		$fields = array_column( $this->detail()['fields'], null, 'id' );
		$this->assertSame( 'seo', $fields['yoast:title']['tab'] );
		$this->assertArrayHasKey( 'yoast:focuskw', $fields );
		$this->assertStringContainsString( '%%title%%', $fields['yoast:title']['preview']['titleTemplate'] );
	}

	public function test_publishing_writes_yoast_meta(): void {
		self::turn_on();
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
		self::turn_on();
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->publish( array( 'yoast:opengraph-image-id' => $image ) );

		$this->assertSame( (string) $image, get_post_meta( $this->page, '_yoast_wpseo_opengraph-image-id', true ) );
		$this->assertSame( wp_get_attachment_url( $image ), get_post_meta( $this->page, '_yoast_wpseo_opengraph-image', true ) );
	}

	public function test_setup_offers_the_switch_and_saves_it(): void {
		$this->person( 'administrator' );

		$this->assertFalse( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
		$this->call( 'PUT', '/admin/setup/page', array( 'enabled' => true, 'seo' => true, 'fields' => array() ) );

		$this->assertTrue( ( new Settings() )->has_seo_tab( 'page' ) );
		$fields = $this->call( 'GET', '/admin/setup/page' )->get_data()['fields'];
		$this->assertNotContains( 'yoast:title', array_column( $fields, 'id' ), 'The tab is turned on as a whole, not field by field.' );

		$this->call( 'PUT', '/admin/setup/page', array( 'enabled' => true, 'fields' => array() ) );
		$this->assertTrue( ( new Settings() )->has_seo_tab( 'page' ), 'Saving without the switch keeps it.' );
	}

	public function test_no_switch_where_yoast_has_no_box(): void {
		\WPSEO_Options::set( 'display-metabox-pt-page', false );
		$this->person( 'administrator' );

		$this->assertNull( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
	}
}
