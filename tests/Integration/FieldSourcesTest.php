<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSource;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\StagedChanges;

/**
 * "Add-ons can bring their own source": a source registered on the action shows its
 * fields in the form, and its values are read and published through it.
 */
final class FieldSourcesTest extends RestTestCase {

	/** A source that keeps one value per entry in an option, the way an add-on might. */
	private static function source(): FieldSource {
		return new class() implements FieldSource {
			public function name(): string {
				return 'ratings';
			}

			public function label(): string {
				return 'Ratings';
			}

			public function fields( string $post_type, int $post_id = 0 ): array {
				return 'post' === $post_type ? array( Field::describe( 'ratings:stars', 'ratings', 'number', 'Stars', 'stars' ) ) : array();
			}

			public function read( array $field, int|string $object_id ): mixed {
				return get_option( 'ratings_' . $object_id, null );
			}

			public function write( array $field, int|string $object_id, mixed $value ): void {
				update_option( 'ratings_' . $object_id, $value );
			}
		};
	}

	private function entries( FieldSources $sources ): Entries {
		$settings = new Settings();
		$detector = new FieldDetector( $settings, $sources );
		return new Entries( $detector, new FieldValues( $sources ), new StagedChanges(), new Permissions( $detector ) );
	}

	public function test_the_built_in_sources_are_made_in_one_place_in_their_order(): void {
		$names = array_keys( FieldSources::built_in()->all() );
		$this->assertSame( FieldSources::BUILT_IN, array_slice( $names, 0, count( FieldSources::BUILT_IN ) ) );
	}

	public function test_add_ons_register_a_source_on_the_action(): void {
		$add = static fn( FieldSources $sources ) => $sources->add( self::source() );
		add_action( 'wpcollections_register_field_sources', $add );

		$sources = new FieldSources( new WordPressSource() );

		$this->assertSame( array( 'wordpress', 'ratings' ), array_keys( $sources->all() ) );
		remove_action( 'wpcollections_register_field_sources', $add );
	}

	public function test_the_setup_page_names_every_source(): void {
		$detector = new FieldDetector( new Settings(), new FieldSources( new WordPressSource(), self::source() ) );

		$this->assertSame( 'WordPress', $detector->source_label( 'wordpress' ) );
		$this->assertSame( 'Ratings', $detector->source_label( 'ratings' ) );
		$this->assertSame( 'my_filter', $detector->source_label( 'my_filter' ), 'a field from the wpcollections_fields filter' );
	}

	public function test_an_add_on_field_is_shown_saved_and_published_through_its_source(): void {
		$post = self::factory()->post->create( array( 'post_title' => 'Rated' ) );
		update_option( 'ratings_' . $post, '3' );
		$this->person( Role::NAME );
		$entries = $this->entries( new FieldSources( new WordPressSource(), self::source() ) );

		$detail = $entries->detail( 'entry', (string) $post );
		$this->assertContains( 'ratings:stars', array_column( $detail['fields'], 'id' ) );
		$this->assertSame( 3, (int) $detail['values']->{'ratings:stars'} );

		$entries->save( 'entry', (string) $post, array( 'ratings:stars' => 5 ) );
		$this->assertSame( '3', get_option( 'ratings_' . $post ), 'Saving keeps the website as it is.' );

		$this->assertSame( 'published', $entries->publish( 'entry', (string) $post, false )['status'] );
		$this->assertSame( 5, (int) get_option( 'ratings_' . $post ) );
	}
}
