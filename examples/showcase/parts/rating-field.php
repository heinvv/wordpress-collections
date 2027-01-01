<?php

use CollectionsDashboard\FieldTypes\BasicType;
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSource;

defined( 'ABSPATH' ) || exit;

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! interface_exists( FieldSource::class ) ) {
			return;
		}

		final class Collections_Showcase_Rating_Source implements FieldSource {
			public function name(): string {
				return 'showcase-rating';
			}

			public function label(): string {
				return 'Showcase rating';
			}

			public function fields( string $post_type, int $post_id = 0 ): array {
				if ( COLLECTIONS_SHOWCASE_EVENT !== $post_type ) {
					return array();
				}
				return array( Field::describe( 'showcase-rating:rating', 'showcase-rating', 'stars', 'Rating', 'rating', array( 'instructions' => 'How visitors rated it, from 1 to 5 stars.' ) ) );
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

		final class Collections_Showcase_Stars_Type extends BasicType {
			public function names(): array {
				return array( 'stars' );
			}

			public function clean( array $field, mixed $value, mixed $current ): mixed {
				return is_numeric( $value ) ? max( 1, min( 5, (int) $value ) ) : null;
			}
		}

		add_action( 'wpcollections_register_field_sources', static fn( $sources ) => $sources->add( new Collections_Showcase_Rating_Source() ) );
		add_action( 'wpcollections_register_field_types', static fn( $types ) => $types->add( new Collections_Showcase_Stars_Type() ) );
	}
);
