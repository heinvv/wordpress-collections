<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Sources\WordPressSource;

final class PreviewChanges {

	public const QUERY_ARG       = 'wpc_preview';
	public const NONCE_QUERY_ARG = 'wpc_preview_nonce';

	private const NONCE_ACTION              = 'wpcollections_preview_';
	private const SOURCES_KEPT_IN_POST_META = array( 'acf', 'meta' );
	private const COLUMNS_THAT_MOVE_THE_PAGE = array( 'post_status', 'post_name', 'post_date', 'post_date_gmt' );
	private const META_WRITE_FILTERS        = array(
		'update_post_metadata' => 'keep_updated_meta',
		'add_post_metadata'    => 'keep_added_meta',
		'delete_post_metadata' => 'keep_deleted_meta',
	);

	private array $waiting_meta_by_post    = array();
	private array $waiting_columns_by_post = array();
	private bool $is_showing_waiting_values = false;

	public function __construct( private Items $items, private FieldValues $values, private Permissions $permissions ) {}

	public function register(): void {
		add_action( 'init', array( $this, 'show_if_asked' ), 20 );
	}

	public static function url( \WP_Post $post ): ?string {
		$link = get_preview_post_link( $post );
		return $link ? add_query_arg(
			array(
				self::QUERY_ARG       => $post->ID,
				self::NONCE_QUERY_ARG => wp_create_nonce( self::NONCE_ACTION . $post->ID ),
			),
			$link
		) : null;
	}

	public function show_if_asked(): void {
		if ( is_admin() || wp_doing_ajax() || ! isset( $_GET[ self::QUERY_ARG ], $_GET[ self::NONCE_QUERY_ARG ] ) ) {
			return;
		}
		$post_id = absint( $_GET[ self::QUERY_ARG ] );
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET[ self::NONCE_QUERY_ARG ] ) ), self::NONCE_ACTION . $post_id ) ) {
			return;
		}
		if ( $this->show_waiting_changes( $post_id ) ) {
			nocache_headers();
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	public function show_waiting_changes( int $post_id ): bool {
		$item = $this->items->get( 'entry', (string) $post_id );
		if ( ! $this->items->is_available( $item ) || ! $this->permissions->can( 'edit', 'entry', (string) $post_id ) ) {
			return false;
		}
		$fields  = array_column( $item->fields(), null, 'id' );
		$columns = array();
		$this->catch_writes( true );
		foreach ( $this->items->change( $item )->values as $field_id => $value ) {
			$field = $fields[ $field_id ] ?? null;
			if ( ! $field || ! $field['supported'] ) {
				continue;
			}
			if ( WordPressSource::is_column( $field ) ) {
				$columns[ $field['name'] ] = $value;
			} elseif ( self::is_kept_in_post_meta( $field ) ) {
				$this->values->write( $field, $post_id, $value );
			}
		}
		$this->catch_writes( false );
		$columns_that_keep_the_page                = array_diff_key( WordPressSource::post_values( $columns ), array_flip( self::COLUMNS_THAT_MOVE_THE_PAGE ) );
		$this->waiting_columns_by_post[ $post_id ] = $columns_that_keep_the_page;
		$this->is_showing_waiting_values = true;
		add_filter( 'get_post_metadata', array( $this, 'waiting_meta' ), 1, 4 );
		add_filter( 'posts_results', array( $this, 'with_waiting_columns' ) );
		add_filter( 'the_posts', array( $this, 'with_waiting_columns' ) );
		add_filter( 'the_title', array( $this, 'waiting_title' ), 1, 2 );
		return true;
	}

	private static function is_kept_in_post_meta( array $field ): bool {
		$is_featured_image = WordPressSource::NAME === $field['source'] && '_thumbnail_id' === $field['name'];
		return $is_featured_image || in_array( $field['source'], self::SOURCES_KEPT_IN_POST_META, true );
	}

	private function catch_writes( bool $is_on ): void {
		foreach ( self::META_WRITE_FILTERS as $hook => $method ) {
			$is_on ? add_filter( $hook, array( $this, $method ), PHP_INT_MAX, 5 ) : remove_filter( $hook, array( $this, $method ), PHP_INT_MAX );
		}
		$is_on ? add_filter( 'query', array( $this, 'refuse_writing_queries' ), PHP_INT_MAX ) : remove_filter( 'query', array( $this, 'refuse_writing_queries' ), PHP_INT_MAX );
	}

	public function refuse_writing_queries( string $query ): string {
		$is_reading = (bool) preg_match( '/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $query );
		return $is_reading ? $query : '';
	}

	public function keep_updated_meta( mixed $check, int $post_id, string $meta_key, mixed $meta_value ): bool {
		$this->waiting_meta_by_post[ $post_id ][ $meta_key ] = array( $meta_value );
		return true;
	}

	public function keep_added_meta( mixed $check, int $post_id, string $meta_key, mixed $meta_value ): bool {
		$this->waiting_meta_by_post[ $post_id ][ $meta_key ] ??= $this->stored_meta( $post_id, $meta_key );
		$this->waiting_meta_by_post[ $post_id ][ $meta_key ][] = $meta_value;
		return true;
	}

	public function keep_deleted_meta( mixed $check, int $post_id, string $meta_key ): bool {
		$this->waiting_meta_by_post[ $post_id ][ $meta_key ] = array();
		return true;
	}

	public function waiting_meta( mixed $value, int $post_id, string $meta_key, bool $single ): mixed {
		$waiting = $this->waiting_meta_by_post[ $post_id ] ?? null;
		if ( null === $waiting ) {
			return $value;
		}
		if ( '' === $meta_key ) {
			$all = $this->stored_meta( $post_id, '' );
			foreach ( $waiting as $key => $values ) {
				$all[ $key ] = array_map( 'maybe_serialize', $values );
			}
			return array_filter( $all );
		}
		if ( ! array_key_exists( $meta_key, $waiting ) ) {
			return $value;
		}
		return $single ? array( $waiting[ $meta_key ][0] ?? '' ) : $waiting[ $meta_key ];
	}

	public function with_waiting_columns( array $posts ): array {
		foreach ( $posts as $post ) {
			foreach ( $this->waiting_columns_by_post[ $post->ID ?? 0 ] ?? array() as $column => $value ) {
				$post->$column = $value;
			}
		}
		return $posts;
	}

	public function waiting_title( string $title, int|string $post_id = 0 ): string {
		return $this->waiting_columns_by_post[ (int) $post_id ]['post_title'] ?? $title;
	}

	private function stored_meta( int $post_id, string $meta_key ): array {
		remove_filter( 'get_post_metadata', array( $this, 'waiting_meta' ), 1 );
		$stored = get_post_meta( $post_id, $meta_key, false );
		if ( $this->is_showing_waiting_values ) {
			add_filter( 'get_post_metadata', array( $this, 'waiting_meta' ), 1, 4 );
		}
		return is_array( $stored ) ? $stored : array();
	}
}
