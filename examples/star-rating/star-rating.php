<?php
/**
 * Plugin Name: Collections star rating example
 * Description: A "Rating" field of 1 to 5 stars on posts in Collections: its own field source, field type and control, with no build step.
 * Requires Plugins: collections-dashboard
 */

use CollectionsDashboard\FieldTypes\BasicType;
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSource;

defined( 'ABSPATH' ) || exit;

// The classes come from Collections, so define these once it has loaded.
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! interface_exists( FieldSource::class ) ) {
			return;
		}

		/** Where the field comes from: one meta key, `rating`, on posts. */
		final class Star_Rating_Source implements FieldSource {
			public function name(): string {
				return 'star-rating';
			}

			public function label(): string {
				return 'Star rating';
			}

			public function fields( string $post_type, int $post_id = 0 ): array {
				if ( 'post' !== $post_type ) {
					return array();
				}
				return array( Field::describe( 'star-rating:rating', 'star-rating', 'stars', 'Rating', 'rating', array( 'instructions' => 'From 1 to 5 stars.' ) ) );
			}

			public function read( array $field, int|string $object_id ): mixed {
				return get_post_meta( (int) $object_id, 'rating', true );
			}

			public function write( array $field, int|string $object_id, mixed $value ): void {
				if ( null === $value || '' === $value ) {
					delete_post_meta( (int) $object_id, 'rating' );
					return;
				}
				update_post_meta( (int) $object_id, 'rating', (int) $value );
			}
		}

		/** What a value of the type `stars` is: a whole number from 1 to 5. */
		final class Star_Rating_Type extends BasicType {
			public function names(): array {
				return array( 'stars' );
			}

			public function clean( array $field, mixed $value, mixed $current ): mixed {
				return is_numeric( $value ) ? max( 1, min( 5, (int) $value ) ) : null;
			}
		}

		add_action( 'wpcollections_register_field_sources', static fn( $sources ) => $sources->add( new Star_Rating_Source() ) );
		add_action( 'wpcollections_register_field_types', static fn( $types ) => $types->add( new Star_Rating_Type() ) );
	}
);

// How the type looks in the app: a plain script, run before the app starts.
add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		wp_enqueue_script( 'collections-star-rating', plugins_url( 'stars.js', __FILE__ ), array( 'collections-dashboard-react' ), '1.0.0', true );
	}
);
