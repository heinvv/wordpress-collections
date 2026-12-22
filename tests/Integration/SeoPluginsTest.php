<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Sources\SeoPlugins;
use CollectionsDashboard\Sources\YoastSource;

/**
 * Several SEO plugins at once: one SEO tab, with the fields of the first one. Runs with
 * `WPC_SEO_PLUGINS=all`; see tests/README.md.
 */
final class SeoPluginsTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		if ( ! YoastSource::is_active() || ! ( class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) ) ) {
			$this->markTestSkipped( 'Needs Yoast SEO and another SEO plugin loaded.' );
		}
	}

	public function test_only_the_first_seo_plugin_fills_the_tab(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->person( Role::NAME );

		$sources = array_unique( array_column( array_filter( $this->call( 'GET', '/items/entry/' . $page )->get_data()['fields'], static fn( array $field ) => 'seo' === ( $field['tab'] ?? null ) ), 'source' ) );

		$this->assertSame( YoastSource::class, SeoPlugins::chosen() );
		$this->assertSame( array( YoastSource::NAME ), array_values( $sources ) );
		$this->assertSame( 'Yoast SEO', SeoPlugins::label() );
	}
}
