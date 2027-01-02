<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\CollectionIcons;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;

final class CollectionIconsTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		register_post_type(
			'wpc_icon_event',
			array(
				'show_ui'   => true,
				'label'     => 'Icon events',
				'menu_icon' => 'dashicons-calendar-alt',
			)
		);
		register_post_type(
			'wpc_icon_plain',
			array(
				'show_ui' => true,
				'label'   => 'Plain things',
			)
		);
	}

	public function tear_down(): void {
		unregister_post_type( 'wpc_icon_event' );
		unregister_post_type( 'wpc_icon_plain' );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function save_icon( string $collection, string $icon ): void {
		$this->person( 'administrator' );
		$notice = ( new SetupAdmin( new Settings(), new FieldDetector( new Settings() ) ) )->save(
			array(
				'do'         => 'collection',
				'collection' => $collection,
				'enabled'    => '1',
				'icon'       => $icon,
			)
		);
		$this->assertSame( 'success', $notice[0] );
	}

	private function icon_in_the_app( string $collection ): ?string {
		$collections = array_column( ( new FieldDetector( new Settings() ) )->collections( true ), 'icon', 'name' );
		return $collections[ $collection ] ?? null;
	}

	public function test_each_collection_has_the_icon_of_its_post_type(): void {
		$this->assertSame( 'dashicons-calendar-alt', $this->icon_in_the_app( 'wpc_icon_event' ) );
		$this->assertSame( 'dashicons-admin-post', $this->icon_in_the_app( 'post' ) );
		$this->assertSame( 'dashicons-admin-page', $this->icon_in_the_app( 'page' ) );
		$this->assertSame( '', $this->icon_in_the_app( 'wpc_icon_plain' ) );
	}

	public function test_an_icon_chosen_in_setup_wins_until_it_is_set_back(): void {
		$this->save_icon( 'wpc_icon_event', 'dashicons-tickets-alt' );
		$this->assertSame( 'dashicons-tickets-alt', $this->icon_in_the_app( 'wpc_icon_event' ) );
		$this->save_icon( 'wpc_icon_event', '' );
		$this->assertSame( 'dashicons-calendar-alt', $this->icon_in_the_app( 'wpc_icon_event' ) );
	}

	public function test_only_icons_from_the_list_can_be_chosen(): void {
		$this->save_icon( 'wpc_icon_event', 'dashicons-evil"><script>' );
		$this->assertSame( 'dashicons-calendar-alt', $this->icon_in_the_app( 'wpc_icon_event' ) );
		$this->assertContains( 'dashicons-calendar-alt', CollectionIcons::CHOICES );
	}

	public function test_setup_offers_the_choices_for_a_collection(): void {
		$this->person( 'administrator' );
		$answer = $this->call( 'GET', '/admin/setup/wpc_icon_event' )->get_data();
		$this->assertSame( array( '', 'dashicons-calendar-alt' ), array( $answer['icon'], $answer['wordpressIcon'] ) );
		$this->assertSame( CollectionIcons::CHOICES, $answer['iconChoices'] );
	}
}
