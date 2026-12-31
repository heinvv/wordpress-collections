<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Permissions;

/**
 * Custom fields ("post meta") that a post type uses without ACF looking after them:
 * keys found in the database, and keys registered with register_post_meta(). The type
 * of each is guessed from its registration or its values.
 *
 * A registered key that is not single (several rows per entry) of strings or numbers is a
 * list. A registered array of integers is a relationship when a plugin says which post
 * types the ids point to (`wpcollections_meta_relation`). Other lists and objects are
 * shown but cannot be changed.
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
		if ( 'structured' === $field['type'] ) {
			return null;
		}
		if ( 'repeater' === $field['type'] ) {
			return array_map( static fn( $item ) => array( 'value' => $item ), (array) get_post_meta( (int) $object_id, $field['name'], false ) );
		}
		return get_post_meta( (int) $object_id, $field['name'], true );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$post_id = (int) $object_id;
		if ( 'repeater' === $field['type'] ) {
			// The rows of a key have no order of their own, so the list is written again as a whole.
			delete_post_meta( $post_id, $field['name'] );
			foreach ( (array) $value as $row ) {
				$item = is_array( $row ) ? ( $row['value'] ?? null ) : null;
				if ( null !== $item && '' !== $item ) {
					add_post_meta( $post_id, $field['name'], wp_slash( (string) $item ) );
				}
			}
			return;
		}
		if ( 'relationship' === $field['type'] ) {
			$ids = array_values( array_filter( array_map( 'intval', (array) $value ) ) );
			$ids ? update_post_meta( $post_id, $field['name'], $ids ) : delete_post_meta( $post_id, $field['name'] );
			return;
		}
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
	 * Why the current person may not change a meta field, or '' when they may.
	 *
	 * People with a WordPress role are asked as WordPress asks them: edit_post_meta, which
	 * runs the key's auth_callback. Data managers cannot edit posts in WordPress, so that
	 * would always refuse them; for them, and for an entry that is not saved yet, only an
	 * auth_callback the plugin wrote itself is asked. WordPress's default one (allow keys
	 * without "_", refuse the others) is not, so registered "_" keys stay editable.
	 */
	public static function read_only_reason( array $field, int|string $object_id, string $post_type ): string {
		$post_id  = (int) $object_id;
		$meta_key = (string) $field['name'];
		if ( $post_id > 0 && ! Permissions::has_full_access() ) {
			$allowed = current_user_can( 'edit_post_meta', $post_id, $meta_key );
		} else {
			$callback = self::own_auth_callback( $meta_key, $post_type );
			$allowed  = null === $callback || (bool) call_user_func( $callback, ! is_protected_meta( $meta_key, 'post' ), $meta_key, $post_id, get_current_user_id(), 'edit_post_meta', array( 'edit_post_meta' ) );
		}
		return $allowed ? '' : __( 'The plugin or theme that added this field does not let you change it.', 'collections-dashboard' );
	}

	private static function own_auth_callback( string $meta_key, string $post_type ): ?callable {
		$arguments = get_registered_meta_keys( 'post', $post_type )[ $meta_key ] ?? get_registered_meta_keys( 'post' )[ $meta_key ] ?? array();
		$callback  = $arguments['auth_callback'] ?? null;
		return is_callable( $callback ) && ! in_array( $callback, array( '__return_true', '__return_false' ), true ) ? $callback : null;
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
				) + array_intersect_key( $detected, array_flip( array( 'choices', 'default_value', 'subFields', 'isOrdered', 'buttonLabel', 'postTypes', 'max' ) ) )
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
			$label = ! empty( $registered[ $meta_key ]['label'] )
				? $registered[ $meta_key ]['label']
				: ucfirst( trim( str_replace( array( '_', '-' ), ' ', $meta_key ) ) );
			$detected[ $meta_key ] = match ( true ) {
				$has_several_rows => self::list_of( $registered[ $meta_key ] ?? null, $label ),
				default => self::relationship_of( $registered[ $meta_key ] ?? null, $meta_key, $post_type )
					?? $this->guess_meta_type( $registered[ $meta_key ]['type'] ?? '', $this->sample_values( $post_type, $meta_key ) ),
			};
			$detected[ $meta_key ]['label'] = $label;
			$detected[ $meta_key ] = array_merge( $detected[ $meta_key ], $this->registered_details( $registered[ $meta_key ] ?? array(), $detected[ $meta_key ]['type'] ) );
		}
		$this->cache[ $post_type ] = $detected;
		return $detected;
	}

	/**
	 * A registered key that is not single, of strings or numbers, is a list: one row per value.
	 * Rows of a key that is not registered could mean anything, so they stay read-only.
	 */
	private static function list_of( ?array $arguments, string $label ): array {
		$type = $arguments['type'] ?? '';
		if ( null === $arguments || ! empty( $arguments['single'] ) || ! in_array( $type, array( 'string', 'integer', 'number' ), true ) ) {
			return array( 'type' => 'structured' );
		}
		return array(
			'type'        => 'repeater',
			'isOrdered'   => false,
			'buttonLabel' => __( 'Add value', 'collections-dashboard' ),
			'subFields'   => array( Field::describe( 'value', self::NAME, 'string' === $type ? 'text' : 'number', $label, 'value' ) ),
		);
	}

	/**
	 * A registered array of integers is a list of entries, when a plugin says which post types
	 * the ids point to. Nothing in the registration itself tells ids from other numbers.
	 */
	private static function relationship_of( ?array $arguments, string $meta_key, string $post_type ): ?array {
		$schema = is_array( $arguments['show_in_rest'] ?? null ) ? (array) ( $arguments['show_in_rest']['schema'] ?? array() ) : array();
		if ( null === $arguments || 'array' !== ( $arguments['type'] ?? '' ) || 'integer' !== ( $schema['items']['type'] ?? '' ) ) {
			return null;
		}
		/**
		 * Says which post types a registered meta key of integers (type array, single) points to,
		 * so it can be changed as a list of entries. Leave it empty to keep the key read-only.
		 *
		 * @since 0.1.0
		 *
		 * @param string[] $post_types The post types the ids are entries of.
		 * @param string   $meta_key   The meta key.
		 * @param string   $post_type  The post type the key is on.
		 * @param array    $arguments  What the key was registered with.
		 */
		$post_types = array_values( array_filter( (array) apply_filters( 'wpcollections_meta_relation', array(), $meta_key, $post_type, $arguments ), 'post_type_exists' ) );
		if ( ! $post_types ) {
			return null;
		}
		return array_filter(
			array(
				'type'      => 'relationship',
				'postTypes' => $post_types,
				'max'       => (int) ( $schema['maxItems'] ?? 0 ),
			)
		);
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
		if ( in_array( $type, array( 'structured', 'repeater', 'relationship' ), true ) ) {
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
