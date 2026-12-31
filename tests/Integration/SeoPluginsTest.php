<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Sources\SeoPlugins;
use CollectionsDashboard\Sources\YoastSource;

final class SeoPluginsTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		if ( count( SeoPlugins::active() ) < 2 ) {
			$this->markTestSkipped( 'Needs two or more SEO plugins loaded: WPC_SEO_PLUGINS=all.' );
		}
	}

	private function seo_fields_of_a_page(): array {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->person( Role::NAME );
		return array_values( array_filter( $this->call( 'GET', '/items/entry/' . $page )->get_data()['fields'], static fn( array $field ) => 'seo' === ( $field['tab'] ?? null ) ) );
	}

	public function test_every_active_seo_plugin_fills_the_tab(): void {
		$names_of_active_sources = array_map( static fn( string $seo_source_class ) => constant( $seo_source_class . '::NAME' ), SeoPlugins::active() );

		$this->assertSame( $names_of_active_sources, array_values( array_unique( array_column( $this->seo_fields_of_a_page(), 'source' ) ) ), 'In the order Yoast SEO, Rank Math, All in One SEO.' );
	}

	public function test_each_plugin_has_its_own_sections_on_the_tab(): void {
		$sections_by_source = array();
		foreach ( $this->seo_fields_of_a_page() as $field ) {
			$sections_by_source[ $field['source'] ][] = $field['section'];
		}

		$this->assertSame( array( 'Yoast SEO', 'Yoast SEO · Social media' ), array_values( array_unique( $sections_by_source[ YoastSource::NAME ] ) ) );
		foreach ( $sections_by_source as $sections ) {
			$this->assertNotContains( '', $sections, 'No field is left outside its plugin’s section.' );
		}
	}

	public function test_the_switch_stays_while_another_plugin_has_its_box(): void {
		\WPSEO_Options::set( 'display-metabox-pt-page', false );
		$this->person( 'administrator' );

		$this->assertIsBool( $this->call( 'GET', '/admin/setup/page' )->get_data()['seo'] );
		$this->assertNotContains( 'yoast:title', array_column( $this->seo_fields_of_a_page(), 'id' ) );
	}

	public function test_setup_names_every_plugin(): void {
		$labels = array_map( static fn( string $seo_source_class ) => constant( $seo_source_class . '::LABEL' ), SeoPlugins::active() );

		$this->assertSame( wp_sprintf_l( '%l', $labels ), SeoPlugins::label() );
		$this->assertStringContainsString( 'Yoast SEO', SeoPlugins::label() );
	}
}
