<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Sources\RankMathSource;
use CollectionsDashboard\Sources\SeoPlugins;

final class RankMathTest extends RestTestCase {

	private int $page;

	public function set_up(): void {
		parent::set_up();
		if ( ! SeoPlugins::fills_the_tab( RankMathSource::class ) ) {
			$this->markTestSkipped( 'Rank Math is not loaded.' );
		}
		$this->page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About',
				'post_status' => 'publish',
			)
		);
	}

	private static function set_up_fields_and_seo_tab( array $fields_on = array(), ?bool $seo = null ): void {
		( new Settings() )->save_collection( 'page', true, array_fill_keys( $fields_on, array( 'form' => true ) ), array(), $seo );
	}

	private static function set_titles_and_meta_setting( string $key, mixed $value ): void {
		$titles         = (array) get_option( 'rank-math-options-titles', array() );
		$titles[ $key ] = $value;
		update_option( 'rank-math-options-titles', $titles );
	}

	private function detail(): array {
		return $this->call( 'GET', '/items/entry/' . $this->page )->get_data();
	}

	private function publish( array $values ): void {
		$saved = $this->call( 'PUT', '/items/entry/' . $this->page, array( 'values' => $values ) );
		$this->assertSame( 200, $saved->get_status(), (string) wp_json_encode( $saved->get_data() ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->page ) ) ) );
	}

	public function test_the_seo_tab_has_rank_maths_fields(): void {
		$this->person( Role::NAME );

		$fields = array_column( $this->detail()['fields'], null, 'id' );

		$this->assertSame( 'seo', $fields['rankmath:title']['tab'] );
		$this->assertArrayHasKey( 'rankmath:description', $fields );
		$this->assertArrayHasKey( 'rankmath:focus_keyword', $fields );
		$this->assertSame( '%word%', $fields['rankmath:title']['preview']['wordFormat'] );
		$this->assertSame( 'rankmath:description', $fields['rankmath:title']['preview']['descriptionField'] );
		$this->assertStringContainsString( '%title%', $fields['rankmath:title']['preview']['titleTemplate'] );
	}

	public function test_fields_that_can_take_a_page_out_of_search_engines_wait_for_an_admin(): void {
		$this->person( Role::NAME );
		$ids = array_column( $this->detail()['fields'], 'id' );
		foreach ( array( 'rankmath:noindex', 'rankmath:nofollow', 'rankmath:canonical_url' ) as $id ) {
			$this->assertNotContains( $id, $ids );
		}

		self::set_up_fields_and_seo_tab( array( 'rankmath:noindex' ) );

		$this->assertContains( 'rankmath:noindex', array_column( $this->detail()['fields'], 'id' ) );
	}

	public function test_an_admin_can_turn_the_tab_off(): void {
		self::set_up_fields_and_seo_tab( array(), false );
		$this->person( Role::NAME );

		$this->assertSame( array(), array_values( array_filter( array_column( $this->detail()['fields'], 'tab' ) ) ) );
	}

	public function test_publishing_writes_rank_math_meta(): void {
		self::set_up_fields_and_seo_tab( array( 'rankmath:canonical_url' ) );
		$this->person( Role::NAME );
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->publish(
			array(
				'rankmath:title'             => 'About us %sep% %sitename%',
				'rankmath:description'       => 'Who we are.',
				'rankmath:focus_keyword'     => 'studio, design',
				'rankmath:canonical_url'     => 'https://example.com/original/',
				'rankmath:pillar_content'    => true,
				'rankmath:facebook_title'    => 'Meet us',
				'rankmath:facebook_image_id' => $image,
			)
		);

		$this->assertSame( 'About us %sep% %sitename%', get_post_meta( $this->page, 'rank_math_title', true ) );
		$this->assertSame( 'Who we are.', get_post_meta( $this->page, 'rank_math_description', true ) );
		$this->assertSame( 'studio,design', str_replace( ', ', ',', get_post_meta( $this->page, 'rank_math_focus_keyword', true ) ) );
		$this->assertSame( 'https://example.com/original/', get_post_meta( $this->page, 'rank_math_canonical_url', true ) );
		$this->assertSame( 'on', get_post_meta( $this->page, 'rank_math_pillar_content', true ) );
		$this->assertSame( 'Meet us', get_post_meta( $this->page, 'rank_math_facebook_title', true ) );
		$this->assertSame( (string) $image, get_post_meta( $this->page, 'rank_math_facebook_image_id', true ) );
		$this->assertSame( wp_get_attachment_url( $image ), get_post_meta( $this->page, 'rank_math_facebook_image', true ), 'Rank Math reads the address.' );

		$this->publish(
			array(
				'rankmath:title'          => '',
				'rankmath:pillar_content' => false,
			)
		);
		$this->assertSame( '', get_post_meta( $this->page, 'rank_math_title', true ) );
		$this->assertSame( '', get_post_meta( $this->page, 'rank_math_pillar_content', true ) );
	}

	public function test_the_robots_fields_write_one_list_together(): void {
		self::set_up_fields_and_seo_tab( array( 'rankmath:noindex', 'rankmath:nofollow' ) );
		$this->person( Role::NAME );

		$this->publish( array( 'rankmath:nofollow' => 'nofollow' ) );
		$this->assertEqualsCanonicalizing( array( 'index', 'nofollow' ), get_post_meta( $this->page, 'rank_math_robots', true ), 'Starts from the collection: shown.' );

		$this->publish( array( 'rankmath:noindex' => 'noindex' ) );
		$this->assertEqualsCanonicalizing( array( 'noindex', 'nofollow' ), get_post_meta( $this->page, 'rank_math_robots', true ), 'Keeps nofollow.' );
		$this->assertFalse( \RankMath\Helper::is_post_indexable( $this->page, false ), 'Rank Math reads it so.' );
		$values = $this->detail()['values'];
		$this->assertSame( 'noindex', $values->{'rankmath:noindex'} );
		$this->assertSame( 'nofollow', $values->{'rankmath:nofollow'} );

		$this->publish(
			array(
				'rankmath:noindex'  => 'default',
				'rankmath:nofollow' => 'default',
			)
		);
		$this->assertSame( '', get_post_meta( $this->page, 'rank_math_robots', true ), 'Back to the collection: no list, as Rank Math does.' );
	}

	public function test_other_robots_stay(): void {
		self::set_up_fields_and_seo_tab( array( 'rankmath:noindex' ) );
		update_post_meta( $this->page, 'rank_math_robots', array( 'index', 'noarchive' ) );
		$this->person( Role::NAME );

		$this->publish( array( 'rankmath:noindex' => 'noindex' ) );

		$this->assertEqualsCanonicalizing( array( 'noindex', 'noarchive' ), get_post_meta( $this->page, 'rank_math_robots', true ) );
	}

	public function test_the_choice_as_the_collection_says_what_the_collection_does(): void {
		self::set_titles_and_meta_setting( 'pt_page_custom_robots', 'on' );
		self::set_titles_and_meta_setting( 'pt_page_robots', array( 'noindex' ) );
		self::set_up_fields_and_seo_tab( array( 'rankmath:noindex' ) );
		$this->person( Role::NAME );

		$fields = array_column( $this->detail()['fields'], null, 'id' );

		$this->assertSame( 'As the collection: no', $fields['rankmath:noindex']['choices'][0]['label'] );
	}

	public function test_setup_names_rank_math_and_its_switch_works(): void {
		$this->person( 'administrator' );

		$setup = $this->call( 'GET', '/admin/setup/page' )->get_data();
		$this->assertTrue( $setup['seo'] );
		$this->assertStringContainsString( 'Rank Math', $setup['seoPlugin'] );
		$fields = array_column( $setup['fields'], null, 'id' );
		$this->assertSame( 'seo', $fields['rankmath:title']['place'] );
		$this->assertFalse( $fields['rankmath:canonical_url']['inForm'] );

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
		$this->assertNotContains( 'rankmath:title', array_column( $this->call( 'GET', '/admin/setup/page' )->get_data()['fields'], 'id' ) );
	}

	public function test_no_switch_where_rank_math_has_no_box(): void {
		if ( count( SeoPlugins::active() ) > 1 ) {
			$this->markTestSkipped( 'Another SEO plugin still has its box on pages.' );
		}
		self::set_titles_and_meta_setting( 'pt_page_add_meta_box', 'off' );
		$this->person( 'administrator' );

		$this->assertNull( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
	}
}
