<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Slots;

/**
 * Sites and agencies add their own content to places in the app.
 */
final class SlotsTest extends \WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		Slots::reset();
	}

	public function tear_down(): void {
		Slots::reset();
		parent::tear_down();
	}

	public function test_html_goes_to_its_slot_in_order_of_priority(): void {
		wpcollections_add_to_slot( 'footer', '<p>Second</p>', 20 );
		wpcollections_add_to_slot( 'footer', '<p>First</p>', 5 );
		wpcollections_add_to_slot( 'sidebar.bottom', '<a href="https://studio.example">Studio</a>' );

		$slots = Slots::for_app();
		$this->assertSame( array( '<p>First</p>', '<p>Second</p>' ), $slots['footer'] );
		$this->assertSame( array( '<a href="https://studio.example">Studio</a>' ), $slots['sidebar.bottom'] );
		$this->assertArrayNotHasKey( 'header', $slots, 'Empty slots are left out' );
	}

	public function test_html_is_cleaned_like_post_content(): void {
		wpcollections_add_to_slot( 'header', '<p onclick="steal()">Hi</p><script>steal()</script>' );

		$this->assertSame( array( '<p>Hi</p>' ), Slots::for_app()['header'] );
	}

	public function test_the_pages_have_slots_too(): void {
		foreach ( array( 'entry.top', 'entry.aside', 'entry.actions', 'collection.top', 'review.top' ) as $slot ) {
			wpcollections_add_to_slot( $slot, '<p>' . $slot . '</p>' );
		}

		$slots = Slots::for_app();
		$this->assertSame( array( '<p>entry.aside</p>' ), $slots['entry.aside'] );
		$this->assertCount( 5, $slots );
	}

	public function test_unknown_slots_are_refused(): void {
		$this->setExpectedIncorrectUsage( 'CollectionsDashboard\Slots::add' );
		wpcollections_add_to_slot( 'sidebar.middle', '<p>Lost</p>' );

		$this->assertSame( array(), Slots::for_app() );
	}

	public function test_a_filter_can_change_a_slot(): void {
		wpcollections_add_to_slot( 'footer', '<p>From the agency</p>' );
		add_filter( 'wpcollections_slot', static fn( array $html, string $slot ) => 'footer' === $slot ? array( '<p>From the site</p>' ) : $html, 10, 2 );

		$this->assertSame( array( '<p>From the site</p>' ), Slots::for_app()['footer'] );
	}
}
