<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Settings;

final class MenuGroupsTest extends RestTestCase {

	public function tear_down(): void {
		delete_option( 'wpcollections_settings' );
		remove_all_filters( 'wpcollections_menu' );
		parent::tear_down();
	}

	public function test_an_administrator_makes_groups_of_their_own_for_the_menu(): void {
		$this->person( 'administrator' );
		$answer = $this->call(
			'PUT',
			'/admin/menu',
			array(
				'groups' => array(
					array( 'label' => ' <b>Website</b> ', 'collections' => array( 'page', 'post', 'not_a_type' ) ),
					array( 'label' => 'Again', 'collections' => array( 'post' ) ),
					array( 'label' => '', 'collections' => array( 'post' ) ),
				),
			)
		)->get_data();

		$expected = array(
			array( 'label' => 'Website', 'collections' => array( 'page', 'post' ) ),
			array( 'label' => 'Again', 'collections' => array() ),
		);
		$this->assertSame( $expected, $answer['menu'] );
		$this->assertSame( $expected, $this->call( 'GET', '/admin/setup' )->get_data()['menu'] );
		$this->assertSame( $expected, $this->call( 'GET', '/start' )->get_data()['menu'] );
	}

	public function test_saving_a_collection_in_setup_keeps_the_menu(): void {
		$settings = new Settings();
		$settings->save_menu_groups( array( array( 'label' => 'Shop', 'collections' => array( 'post' ) ) ), array( 'post' ) );
		$settings->save_collection( 'post', true, array() );

		$this->assertSame( array( array( 'label' => 'Shop', 'collections' => array( 'post' ) ) ), $settings->menu_groups() );
	}

	public function test_code_changes_the_menu_groups(): void {
		add_filter( 'wpcollections_menu', static fn( array $groups, array $collections ) => array( array( 'label' => 'From code', 'collections' => $collections ) ), 10, 2 );
		$this->person( 'administrator' );

		$menu = $this->call( 'GET', '/start' )->get_data()['menu'];

		$this->assertSame( 'From code', $menu[0]['label'] );
		$this->assertContains( 'post', $menu[0]['collections'] );
	}

	public function test_only_administrators_change_the_menu(): void {
		$this->person( 'editor' );
		$this->assertSame( 403, $this->call( 'PUT', '/admin/menu', array( 'groups' => array() ) )->get_status() );
	}
}
