<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Slots;
use CollectionsDashboard\SlotContent;

final class SlotContentTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		Slots::reset();
	}

	public function tear_down(): void {
		Slots::reset();
		delete_option( 'wpcollections_slot_content' );
		parent::tear_down();
	}

	private function save( array $slot_content ): \WP_REST_Response {
		return $this->call( 'PUT', '/admin/appearance', array( 'theme' => array(), 'slotContent' => $slot_content ) );
	}

	public function test_an_administrator_puts_html_in_a_slot_without_code(): void {
		$this->person( 'administrator' );

		$this->assertSame( 200, $this->save( array( 'html' => array( 'footer' => '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>' ) ) )->get_status() );
		SlotContent::add_to_slots();

		$this->assertSame( array( '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>' ), Slots::for_app()['footer'] );
		$this->assertSame( '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>', ( (array) $this->call( 'GET', '/admin/appearance' )->get_data()['slotContent']['html'] )['footer'] );
	}

	public function test_scripts_and_unknown_slots_do_not_get_in(): void {
		$this->person( 'administrator' );

		$this->save(
			array(
				'html' => array(
					'header'       => '<p onclick="steal()">Hello</p><script>steal()</script>',
					'entry.aside'  => '<p>Only code fills this slot</p>',
					'not.a.slot'   => '<p>Nowhere</p>',
				),
			)
		);

		$html = (array) SlotContent::stored()['html'];
		$this->assertSame( array( 'header' ), array_keys( $html ) );
		$this->assertStringNotContainsString( 'script', $html['header'] );
		$this->assertStringNotContainsString( 'onclick', $html['header'] );
	}

	public function test_the_made_by_card_comes_first_at_the_bottom_of_the_sidebar(): void {
		$this->person( 'administrator' );
		wpcollections_add_to_slot( 'sidebar.bottom', '<p>From code</p>' );

		$this->save(
			array(
				'madeBy' => array(
					'name' => 'Studio Example',
					'line' => 'Website by our team',
					'url'  => 'https://studio.example',
				),
			)
		);
		SlotContent::add_to_slots();

		$pieces = Slots::for_app()['sidebar.bottom'];
		$this->assertCount( 2, $pieces );
		$this->assertStringContainsString( 'class="wpc-card" href="https://studio.example"', $pieces[0] );
		$this->assertStringContainsString( '<strong class="wpc-title">Studio Example</strong>Website by our team', $pieces[0] );
		$this->assertStringContainsString( '<span class="wpc-mark">S</span>', $pieces[0], 'Without a logo, the first letter.' );
		$this->assertSame( '<p>From code</p>', $pieces[1] );
	}

	public function test_the_made_by_card_shows_the_logo_and_needs_a_name(): void {
		$this->person( 'administrator' );
		$logo = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$card = SlotContent::made_by_card( SlotContent::clean( array( 'madeBy' => array( 'name' => 'Studio', 'logo' => $logo ) ) )['madeBy'] );
		$this->assertStringContainsString( '<img src="', $card );
		$this->assertStringStartsWith( '<div class="wpc-card">', $card, 'Without a link it is not a link.' );

		$this->assertSame( '', SlotContent::made_by_card( SlotContent::clean( array( 'madeBy' => array( 'line' => 'No name' ) ) )['madeBy'] ) );
	}

	public function test_a_link_that_is_not_a_web_or_mail_address_is_dropped(): void {
		$cleaned = SlotContent::clean( array( 'madeBy' => array( 'name' => 'Studio', 'url' => 'javascript:alert(1)' ) ) );

		$this->assertSame( '', $cleaned['madeBy']['url'] );
	}

	public function test_only_administrators_change_it(): void {
		$this->person( 'editor' );

		$this->assertSame( 403, $this->save( array( 'html' => array( 'footer' => '<p>Hi</p>' ) ) )->get_status() );
		$this->assertSame( array(), (array) SlotContent::stored()['html'] );
	}
}
