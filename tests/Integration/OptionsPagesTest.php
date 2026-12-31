<?php

namespace CollectionsDashboard\Tests\Integration {

	use CollectionsDashboard\FieldDetector;
	use CollectionsDashboard\FieldTypes\FieldTypes;
	use CollectionsDashboard\Role;
	use CollectionsDashboard\Settings;
	use CollectionsDashboard\SetupAdmin;
	use CollectionsDashboard\Sources\FieldSources;
	use CollectionsDashboard\Tests\Integration\Support\OptionsPages;

	final class OptionsPagesTest extends RestTestCase {

		private const PAGE = 'site-settings';

		private string $group;

		public function set_up(): void {
			parent::set_up();
			if ( ( new \ReflectionFunction( 'acf_get_options_pages' ) )->getFileName() !== __FILE__ ) {
				$this->markTestSkipped( 'A plugin with real options pages is loaded.' );
			}
			OptionsPages::add( self::PAGE, 'Site settings', 'read' );
			OptionsPages::add( 'empty-page', 'Nothing here' );
			add_filter( 'acf/location/rule_match/options_page', array( OptionsPages::class, 'matches_location' ), 10, 3 );
			$this->group = 'group_site_' . $this->name();
			acf_add_local_field_group(
				array(
					'key'      => $this->group,
					'title'    => 'Contact',
					'fields'   => array(
						array( 'key' => 'field_phone_' . $this->name(), 'name' => 'phone', 'label' => 'Phone', 'type' => 'text' ),
						array( 'key' => 'field_open_' . $this->name(), 'name' => 'open', 'label' => 'Open now', 'type' => 'true_false' ),
					),
					'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => self::PAGE ) ) ),
				)
			);
			update_option( 'options_phone', '555-0100' );
			$this->person( Role::NAME );
		}

		public function tear_down(): void {
			acf_remove_local_field_group( $this->group );
			OptionsPages::forget();
			delete_option( 'options_phone' );
			delete_option( 'options_open' );
			delete_option( 'options_logo' );
			delete_option( 'wpcollections_staged_singles' );
			delete_option( 'wpcollections_history_singles' );
			delete_option( 'wpcollections_settings' );
			parent::tear_down();
		}

		private function phone(): string {
			return 'acf:field_phone_' . $this->name();
		}

		private function save( array $values ): \WP_REST_Response {
			return $this->call( 'PUT', '/items/single/' . self::PAGE, array( 'values' => $values ) );
		}

		private function publish(): array {
			return $this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'single', 'id' => self::PAGE ) ) ) )->get_data();
		}

		public function test_an_options_page_with_fields_is_a_single_in_the_app(): void {
			$singles = $this->call( 'GET', '/start' )->get_data()['singles'];

			$this->assertSame( array( self::PAGE ), array_column( $singles, 'name' ) );
			$this->assertSame( 'Site settings', $singles[0]['label'] );
			$this->assertArrayNotHasKey( 'postId', $singles[0] );
		}

		public function test_a_single_opens_with_its_fields_and_the_values_on_the_website(): void {
			$detail = $this->call( 'GET', '/items/single/' . self::PAGE )->get_data();

			$this->assertSame( 'single', $detail['kind'] );
			$this->assertSame( 'Site settings', $detail['title'] );
			$this->assertNull( $detail['collection'] );
			$this->assertSame( 'unchanged', $detail['state'] );
			$this->assertSame( array( $this->phone(), 'acf:field_open_' . $this->name() ), array_column( $detail['fields'], 'id' ) );
			$this->assertSame( '555-0100', ( (array) $detail['values'] )[ $this->phone() ] );
			$this->assertSame( array(), $detail['history'] );
		}

		public function test_saving_a_single_waits_until_it_is_published(): void {
			$this->assertSame( 200, $this->save( array( $this->phone() => '555-0199' ) )->get_status() );

			$this->assertSame( '555-0100', get_option( 'options_phone' ) );
			$detail = $this->call( 'GET', '/items/single/' . self::PAGE )->get_data();
			$this->assertSame( 'edited', $detail['state'] );
			$this->assertSame( '555-0199', ( (array) $detail['values'] )[ $this->phone() ] );
			$this->assertSame( array( $this->phone() => '555-0100' ), (array) $detail['website'] );
			$this->assertContains( self::PAGE, array_column( $this->call( 'GET', '/changes' )->get_data(), 'id' ) );
		}

		public function test_publishing_a_single_writes_its_options_and_keeps_a_history(): void {
			$this->save( array( $this->phone() => '555-0199' ) );

			$this->assertSame( 'published', $this->publish()[0]['status'] );

			$this->assertSame( '555-0199', get_option( 'options_phone' ) );
			$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data() );
			$history = $this->call( 'GET', '/items/single/' . self::PAGE )->get_data()['history'];
			$this->assertSame( array( 'published', 'saved' ), array_column( $history, 'action' ) );
			$this->assertSame( array( 'Phone' ), $history[0]['labels'] );
		}

		public function test_discarding_a_single_forgets_the_change(): void {
			$this->save( array( $this->phone() => '555-0199' ) );

			$this->assertSame( 200, $this->call( 'DELETE', '/changes/single/' . self::PAGE )->get_status() );

			$this->assertSame( 'unchanged', $this->call( 'GET', '/items/single/' . self::PAGE )->get_data()['state'] );
			$this->assertSame( '555-0100', get_option( 'options_phone' ) );
		}

		public function test_a_single_cannot_be_trashed_and_an_unknown_one_is_not_found(): void {
			$this->assertSame( 404, $this->call( 'DELETE', '/items/single/' . self::PAGE )->get_status() );
			$this->assertSame( 404, $this->call( 'GET', '/items/single/empty-page' )->get_status() );
			$this->assertSame( 404, $this->call( 'GET', '/items/single/no-such-page' )->get_status() );
		}

		public function test_only_people_with_the_capability_of_the_page_open_it(): void {
			$this->person( 'author' );
			wp_get_current_user()->add_cap( Role::ACCESS );
			$this->assertSame( 200, $this->call( 'GET', '/items/single/' . self::PAGE )->get_status() );

			OptionsPages::add( self::PAGE, 'Site settings', 'manage_options' );

			$this->assertSame( array(), $this->call( 'GET', '/start' )->get_data()['singles'] );
			$this->assertSame( 404, $this->call( 'GET', '/items/single/' . self::PAGE )->get_status() );
		}

		public function test_a_file_on_a_single_or_in_its_waiting_change_counts_as_used(): void {
			$logos = 'group_logos_' . $this->name();
			acf_add_local_field_group(
				array(
					'key'      => $logos,
					'title'    => 'Logos',
					'fields'   => array( array( 'key' => 'field_logo_' . $this->name(), 'name' => 'logo', 'label' => 'Logo', 'type' => 'image' ) ),
					'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => self::PAGE ) ) ),
				)
			);
			$live    = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
			$waiting = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
			update_option( 'options_logo', (string) $live );
			update_option( '_options_logo', 'field_logo_' . $this->name() );

			$this->save( array( 'acf:field_logo_' . $this->name() => $waiting ) );
			$used_live    = $this->call( 'GET', '/media/' . $live . '/usage' )->get_data()['usedIn'];
			$used_waiting = $this->call( 'GET', '/media/' . $waiting . '/usage' )->get_data()['usedIn'];
			$removing     = $this->call( 'DELETE', '/media/' . $waiting )->get_status();
			acf_remove_local_field_group( $logos );
			delete_option( '_options_logo' );

			$this->assertSame( array( array( 'kind' => 'single', 'id' => '', 'title' => 'Site settings', 'collection' => null ) ), $used_live );
			$this->assertSame( array( array( 'kind' => 'single', 'id' => self::PAGE, 'title' => 'Site settings', 'collection' => null, 'waiting' => true ) ), $used_waiting );
			$this->assertSame( 409, $removing );
		}

		public function test_setup_lists_a_single_and_saves_its_fields(): void {
			$this->person( 'administrator' );
			$settings = new Settings();
			$setup    = new SetupAdmin( $settings, new FieldDetector( $settings, FieldSources::built_in( $settings, FieldTypes::built_in() ) ) );

			$this->assertSame( array( 'label' => 'Site settings', 'enabled' => true ), $setup->items()[ 'options:' . self::PAGE ] );
			$this->assertFalse( $setup->offers_seo_tab( 'options:' . self::PAGE ) );
			$this->assertSame( array( $this->phone(), 'acf:field_open_' . $this->name() ), array_column( $setup->fields_of( 'options:' . self::PAGE ), 'id' ) );

			$notice = $setup->save(
				array(
					'do'         => 'collection',
					'collection' => 'options:' . self::PAGE,
					'enabled'    => false,
					'fields'     => array( $this->phone() => array( 'form' => true, 'label' => 'Telephone' ) ),
				)
			);

			$this->assertSame( 'success', $notice[0] );
			$this->assertFalse( $setup->switches()[ 'options:' . self::PAGE ] );
			$this->person( Role::NAME );
			$this->assertSame( array(), $this->call( 'GET', '/start' )->get_data()['singles'] );
		}
	}
}

namespace {

	use CollectionsDashboard\Tests\Integration\Support\OptionsPages;

	if ( ! function_exists( 'acf_get_options_pages' ) ) {
		function acf_get_options_pages(): array|false {
			return OptionsPages::$pages ? array_values( OptionsPages::$pages ) : false;
		}
	}
}
