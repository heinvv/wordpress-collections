<?php

namespace CollectionsDashboard\Tests\Integration;

use AIOSEO\Plugin\Common\Models\Post as AioseoPost;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Sources\AioseoSource;
use CollectionsDashboard\Sources\SeoPlugins;

/**
 * The SEO tab with All in One SEO's fields, which AIOSEO keeps in a table of its own. Runs with
 * `WPC_SEO_PLUGINS=aioseo`; see tests/README.md.
 */
final class AioseoTest extends RestTestCase {

	private int $page;

	public function set_up(): void {
		parent::set_up();
		if ( AioseoSource::class !== SeoPlugins::chosen() ) {
			$this->markTestSkipped( 'All in One SEO is not loaded, or another SEO plugin goes first.' );
		}
		$this->page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About',
				'post_status' => 'publish',
			)
		);
	}

	public function tear_down(): void {
		// AIOSEO keeps its settings in memory too, past the rollback of the database.
		if ( function_exists( 'aioseo' ) ) {
			aioseo()->dynamicOptions->searchAppearance->postTypes->page->advanced->showMetaBox = true;
		}
		parent::tear_down();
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

	private function saved(): AioseoPost {
		return AioseoPost::getPost( $this->page );
	}

	public function test_the_seo_tab_has_aioseos_fields(): void {
		$this->person( Role::NAME );

		$fields = array_column( $this->detail()['fields'], null, 'id' );

		$this->assertSame( 'seo', $fields['aioseo:title']['tab'] );
		$this->assertArrayHasKey( 'aioseo:description', $fields );
		$this->assertArrayHasKey( 'aioseo:focus_keyword', $fields );
		$this->assertSame( '#word', $fields['aioseo:title']['preview']['wordFormat'] );
		$this->assertStringContainsString( '#post_title', $fields['aioseo:title']['preview']['titleTemplate'] );
	}

	public function test_fields_that_can_take_a_page_out_of_search_engines_wait_for_an_admin(): void {
		$this->person( Role::NAME );
		$ids = array_column( $this->detail()['fields'], 'id' );
		foreach ( array( 'aioseo:noindex', 'aioseo:nofollow', 'aioseo:canonical_url' ) as $id ) {
			$this->assertNotContains( $id, $ids );
		}

		self::choose( array( 'aioseo:noindex' ) );

		$this->assertContains( 'aioseo:noindex', array_column( $this->detail()['fields'], 'id' ) );
	}

	public function test_an_admin_can_turn_the_tab_off(): void {
		self::choose( array(), false );
		$this->person( Role::NAME );

		$this->assertSame( array(), array_values( array_filter( array_column( $this->detail()['fields'], 'tab' ) ) ) );
	}

	public function test_publishing_saves_through_aioseo(): void {
		self::choose( array( 'aioseo:canonical_url' ) );
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->publish(
			array(
				'aioseo:title'          => 'About us #separator_sa #site_title',
				'aioseo:description'    => 'Who we are.',
				'aioseo:focus_keyword'  => 'studio',
				'aioseo:canonical_url'  => 'https://example.com/original/',
				'aioseo:pillar_content' => true,
				'aioseo:og_title'       => 'Meet us',
				'aioseo:og_image'       => $image,
			)
		);

		$saved = $this->saved();
		$this->assertSame( 'About us #separator_sa #site_title', $saved->title );
		$this->assertSame( 'Who we are.', $saved->description );
		$this->assertSame( 'studio', $saved->focus_keyword );
		$this->assertSame( 'studio', $saved->keyphrases->focus->keyphrase, 'The older keyphrases follow.' );
		$this->assertSame( 'https://example.com/original/', $saved->canonical_url );
		$this->assertTrue( (bool) $saved->pillar_content );
		$this->assertSame( 'Meet us', $saved->og_title );
		$this->assertSame( 'custom_image', $saved->og_image_type );
		$this->assertSame( wp_get_attachment_url( $image ), $saved->og_image_custom_url );
		$this->assertSame( 'About us #separator_sa #site_title', get_post_meta( $this->page, '_aioseo_title', true ), 'AIOSEO copies it to meta for translation plugins.' );

		$values = $this->detail()['values'];
		$this->assertSame( 'studio', $values->{'aioseo:focus_keyword'} );
		$this->assertSame( $image, $values->{'aioseo:og_image'} );

		$this->assertSame( 'Meet us', aioseo()->meta->metaData->getMetaData( get_post( $this->page ) )->og_title, 'AIOSEO’s cache has it.' );

		$this->publish( array( 'aioseo:title' => '' ) );
		$this->assertNull( $this->saved()->title );
		$this->assertSame( 'Who we are.', $this->saved()->description, 'Only the field that changed is saved.' );
	}

	public function test_the_robots_fields_write_one_set_together(): void {
		self::choose( array( 'aioseo:noindex', 'aioseo:nofollow' ) );
		$this->person( Role::NAME );

		$this->publish( array( 'aioseo:nofollow' => 'nofollow' ) );
		$saved = $this->saved();
		$this->assertFalse( (bool) $saved->robots_default );
		$this->assertFalse( (bool) $saved->robots_noindex, 'Starts from the collection: shown.' );
		$this->assertTrue( (bool) $saved->robots_nofollow );

		$this->publish( array( 'aioseo:noindex' => 'noindex' ) );
		$saved = $this->saved();
		$this->assertTrue( (bool) $saved->robots_noindex );
		$this->assertTrue( (bool) $saved->robots_nofollow, 'Keeps nofollow.' );

		$this->publish(
			array(
				'aioseo:noindex'  => 'default',
				'aioseo:nofollow' => 'default',
			)
		);
		$this->assertTrue( (bool) $this->saved()->robots_default, 'Back to AIOSEO’s defaults.' );
		$this->assertSame( 'default', $this->detail()['values']->{'aioseo:noindex'} );
	}

	public function test_setup_names_aioseo_and_its_switch_works(): void {
		$this->person( 'administrator' );

		$setup = $this->call( 'GET', '/admin/setup/page' )->get_data();
		$this->assertTrue( $setup['seo'] );
		$this->assertSame( 'All in One SEO', $setup['seoPlugin'] );
		$fields = array_column( $setup['fields'], null, 'id' );
		$this->assertSame( 'seo', $fields['aioseo:title']['place'] );
		$this->assertFalse( $fields['aioseo:canonical_url']['inForm'] );

		$sent = array_map(
			static fn( array $field ) => array(
				'id'    => $field['id'],
				'form'  => $field['inForm'],
				'place' => $field['place'],
			),
			$setup['fields']
		);
		$this->call( 'PUT', '/admin/setup/page', array( 'enabled' => true, 'seo' => false, 'fields' => $sent ) );

		$this->assertFalse( ( new Settings() )->has_seo_tab( 'page' ) );
	}

	public function test_no_switch_where_aioseo_has_no_box(): void {
		aioseo()->dynamicOptions->searchAppearance->postTypes->page->advanced->showMetaBox = false;
		$this->person( 'administrator' );

		$this->assertNull( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
	}
}
