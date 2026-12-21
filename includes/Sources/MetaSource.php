<?php

namespace CollectionsDashboard\Sources;

/**
 * Custom fields ("post meta") that a post type uses without ACF looking after them:
 * keys found in the database, and keys registered with register_post_meta(). The type
 * of each is guessed from its registration or its values. Values that hold lists or
 * objects are shown but cannot be changed.
 */
final class MetaSource implements FieldSource {

	public const NAME = 'meta';

	/** @var array<string, array> What was found per post type, for this request. */
	private array $cache = array();

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return __( 'Meta field', 'collections-dashboard' );
	}

	/** Drops what was found so far, so the next call looks again. */
	public function forget(): void {
		$this->cache = array();
	}

	public function read( array $field, int|string $object_id ): mixed {
		return 'structured' === $field['type'] ? null : get_post_meta( (int) $object_id, $field['name'], true );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$post_id = (int) $object_id;
		if ( null === $value && 'true_false' !== $field['type'] && self::is_registered( $field['name'], $post_id ) ) {
			// Without a row, WordPress falls back to the registered default again.
			delete_post_meta( $post_id, $field['name'] );
			return;
		}
		if ( null === $value && 'true_false' !== $field['type'] ) {
			metadata_exists( 'post', $post_id, $field['name'] ) && update_post_meta( $post_id, $field['name'], '' );
			return;
		}
		update_post_meta( $post_id, $field['name'], 'true_false' === $field['type'] ? ( $value ? '1' : '0' ) : wp_slash( $value ) );
	}

	private static function is_registered( string $meta_key, int $post_id ): bool {
		return registered_meta_key_exists( 'post', $meta_key ) || registered_meta_key_exists( 'post', $meta_key, (string) get_post_type( $post_id ) );
	}

	/**
	 * Meta fields that exist in the database, or are registered in code, and that
	 * no ACF field looks after.
	 */
	public function fields( string $post_type, int $post_id = 0 ): array {
		$fields = array();
		foreach ( $this->detect_meta( $post_type ) as $meta_key => $detected ) {
			$fields[] = Field::describe(
				'meta:' . $meta_key,
				self::NAME,
				$detected['type'],
				$detected['label'],
				$meta_key,
				array(
					'supported'      => 'structured' !== $detected['type'],
					'shownByDefault' => 'structured' !== $detected['type'] && ( $detected['inRest'] || ! is_protected_meta( $meta_key, 'post' ) ),
					'storageFormat'  => $detected['format'] ?? '',
					'instructions'   => $detected['description'],
				) + array_intersect_key( $detected, array_flip( array( 'choices', 'default_value' ) ) )
			);
		}
		return $fields;
	}

	private function detect_meta( string $post_type ): array {
		if ( isset( $this->cache[ $post_type ] ) ) {
			return $this->cache[ $post_type ];
		}
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT meta.meta_key AS meta_key, COUNT(*) AS total, COUNT(DISTINCT meta.post_id) AS entries
				FROM {$wpdb->postmeta} AS meta INNER JOIN {$wpdb->posts} AS posts ON posts.ID = meta.post_id
				WHERE posts.post_type = %s AND posts.post_status NOT IN ('auto-draft', 'trash', 'inherit')
				GROUP BY meta.meta_key ORDER BY meta.meta_key LIMIT 1000",
				$post_type
			)
		);
		$registered = array_merge( get_registered_meta_keys( 'post' ), get_registered_meta_keys( 'post', $post_type ) );
		$in_use     = array();
		foreach ( $rows as $row ) {
			$in_use[ (string) $row->meta_key ] = (int) $row->total > (int) $row->entries;
		}
		foreach ( $registered as $meta_key => $arguments ) {
			$in_use[ $meta_key ] = ( $in_use[ $meta_key ] ?? false ) || empty( $arguments['single'] );
		}

		$ignored  = '/^(_edit_|_wp_|_thumbnail_id$|_wpcollections_|_oembed_|_encloseme$|_pingme$|_elementor|_menu_item|_acf|_scf|_customize|footnotes$|_yoast_|_rank_math|rank_math_|_aioseo|_jetpack|_wpas_|_et_|_wpb_|_dp_|_?cmplz_|_eael_|_layout_meta)/';
		$detected = array();
		foreach ( $in_use as $meta_key => $has_several_rows ) {
			$meta_key = (string) $meta_key;
			if ( '' === $meta_key || preg_match( $ignored, $meta_key ) || str_ends_with( $meta_key, '_layout_meta' ) ) {
				continue;
			}
			if ( $this->belongs_to_acf( $post_type, $meta_key, $in_use ) ) {
				continue;
			}
			$detected[ $meta_key ] = $has_several_rows
				? array( 'type' => 'structured' )
				: $this->guess_meta_type( $registered[ $meta_key ]['type'] ?? '', $this->sample_values( $post_type, $meta_key ) );
			$detected[ $meta_key ]['label'] = ! empty( $registered[ $meta_key ]['label'] )
				? $registered[ $meta_key ]['label']
				: ucfirst( trim( str_replace( array( '_', '-' ), ' ', $meta_key ) ) );
			$detected[ $meta_key ] = array_merge( $detected[ $meta_key ], $this->registered_details( $registered[ $meta_key ] ?? array(), $detected[ $meta_key ]['type'] ) );
		}
		$this->cache[ $post_type ] = $detected;
		return $detected;
	}

	/**
	 * What register_post_meta() tells about a key: its description, default and,
	 * through its REST schema, the values it allows.
	 */
	private function registered_details( array $arguments, string $type ): array {
		$schema  = is_array( $arguments['show_in_rest'] ?? null ) ? (array) ( $arguments['show_in_rest']['schema'] ?? array() ) : array();
		$details = array(
			'description' => wp_strip_all_tags( (string) ( $arguments['description'] ?? '' ) ),
			'inRest'      => ! empty( $arguments['show_in_rest'] ),
		);
		if ( 'structured' === $type ) {
			return $details;
		}
		if ( ! empty( $schema['enum'] ) && is_array( $schema['enum'] ) ) {
			$details['type']    = 'select';
			$details['choices'] = Field::choices( array_combine( array_map( 'strval', $schema['enum'] ), array_map( 'strval', $schema['enum'] ) ) );
		}
		if ( isset( $arguments['default'] ) && is_scalar( $arguments['default'] ) ) {
			$details['default_value'] = $arguments['default'];
		}
		return $details;
	}

	/** ACF keeps a "_name" row with the field key next to every "name" row. */
	private function belongs_to_acf( string $post_type, string $meta_key, array $in_use ): bool {
		if ( ! AcfSource::is_active() ) {
			return false;
		}
		if ( str_starts_with( $meta_key, '_' ) && isset( $in_use[ substr( $meta_key, 1 ) ] ) ) {
			foreach ( $this->sample_values( $post_type, $meta_key ) as $value ) {
				if ( preg_match( '/^field_[\w-]+$/', $value ) ) {
					return true;
				}
			}
		}
		// Rows of a repeater are called "name_0_sub_name". Without ACF Pro their own fields are unknown.
		if ( preg_match( '/^_?(.+?)_\d+_/', $meta_key, $row ) && isset( $in_use[ '_' . $row[1] ] ) && $this->belongs_to_acf( $post_type, $row[1], $in_use ) ) {
			return true;
		}
		if ( isset( $in_use[ '_' . $meta_key ] ) ) {
			foreach ( $this->sample_values( $post_type, '_' . $meta_key ) as $value ) {
				if ( str_starts_with( $value, 'field_' ) && acf_get_field( strtok( $value, ' ' ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** @return string[] */
	private function sample_values( string $post_type, string $meta_key ): array {
		global $wpdb;
		return array_map(
			'strval',
			$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT DISTINCT meta.meta_value FROM {$wpdb->postmeta} AS meta INNER JOIN {$wpdb->posts} AS posts ON posts.ID = meta.post_id
					WHERE posts.post_type = %s AND meta.meta_key = %s AND meta.meta_value <> '' LIMIT 30",
					$post_type,
					$meta_key
				)
			)
		);
	}

	/** @param string[] $samples */
	private function guess_meta_type( string $registered_type, array $samples ): array {
		$all = static function ( callable $test ) use ( $samples ): bool {
			foreach ( $samples as $sample ) {
				if ( ! $test( $sample ) ) {
					return false;
				}
			}
			return (bool) $samples;
		};
		if ( in_array( $registered_type, array( 'array', 'object' ), true ) ) {
			return array( 'type' => 'structured' );
		}
		foreach ( $samples as $sample ) {
			if ( is_serialized( $sample ) || ( preg_match( '/^[\[{]/', $sample ) && is_array( json_decode( $sample, true ) ) ) ) {
				return array( 'type' => 'structured' );
			}
		}
		if ( 'boolean' === $registered_type || $all( static fn( $sample ) => '0' === $sample || '1' === $sample ) ) {
			return array( 'type' => 'true_false' );
		}
		if ( in_array( $registered_type, array( 'integer', 'number' ), true ) ) {
			return array( 'type' => 'number' );
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^\d{4}-(0\d|1[0-2])-([0-2]\d|3[01])$/', $sample ) ) ) {
			return array(
				'type'   => 'date_picker',
				'format' => 'Y-m-d',
			);
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^(19|20)\d{2}(0\d|1[0-2])([0-2]\d|3[01])$/', $sample ) ) ) {
			return array(
				'type'   => 'date_picker',
				'format' => 'Ymd',
			);
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^-?(0|[1-9]\d{0,14})(\.\d+)?$/', $sample ) ) ) {
			return array( 'type' => 'number' );
		}
		if ( $all( static fn( $sample ) => (bool) is_email( $sample ) ) ) {
			return array( 'type' => 'email' );
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '#^https?://\S+$#', $sample ) ) ) {
			return array( 'type' => 'url' );
		}
		foreach ( $samples as $sample ) {
			if ( strlen( $sample ) > 120 || str_contains( $sample, "\n" ) || preg_match( '/<[a-z][^>]*>/i', $sample ) ) {
				return array( 'type' => 'textarea' );
			}
		}
		return array( 'type' => 'text' );
	}
}
