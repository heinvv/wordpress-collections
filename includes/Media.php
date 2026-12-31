<?php

namespace CollectionsDashboard;

final class Media {

	private const MOST_PLACES_OF_USE_LISTED = 10;

	private FieldDetector $detector;

	private StagedChanges $staged;

	public function __construct( private Permissions $permissions, ?FieldDetector $detector = null, ?StagedChanges $staged = null ) {
		$this->detector = $detector ?? new FieldDetector( new Settings() );
		$this->staged   = $staged ?? new StagedChanges();
	}

	public function update( int $attachment_id, array $input ): array|\WP_Error {
		$found = $this->allowed_attachment_or_error( $attachment_id, 'edit' );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$post = array( 'ID' => $attachment_id );
		if ( isset( $input['title'] ) ) {
			$post['post_title'] = sanitize_text_field( (string) $input['title'] );
		}
		if ( isset( $input['caption'] ) ) {
			$post['post_excerpt'] = wp_kses_post( (string) $input['caption'] );
		}
		if ( isset( $input['description'] ) ) {
			$post['post_content'] = wp_kses_post( (string) $input['description'] );
		}
		if ( count( $post ) > 1 ) {
			$result = wp_update_post( wp_slash( $post ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		if ( isset( $input['alt'] ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( (string) $input['alt'] ) ) );
		}
		return FieldValues::describe_media( $attachment_id );
	}

	public function usage( int $attachment_id ): array {
		global $wpdb;
		$id                          = (string) $attachment_id;
		$id_as_quoted_text_pattern   = '%' . $wpdb->esc_like( '"' . $id . '"' ) . '%';
		$file                        = get_attached_file( $attachment_id );
		$file_name_without_extension = $file ? pathinfo( wp_basename( $file ), PATHINFO_FILENAME ) : '';
		$fixed_post_statuses_sql     = "'publish', 'draft', 'pending', 'private', 'future'";
		$media_field_keys            = self::acf_media_field_keys();
		$media_field_keys_sql        = $media_field_keys ? implode( ', ', array_map( static fn( string $key ) => $wpdb->prepare( '%s', $key ), $media_field_keys ) ) : "''";

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The statuses are a fixed list, and every media field key has been through $wpdb->prepare().
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
				WHERE p.post_status IN ({$fixed_post_statuses_sql}) AND p.post_type NOT IN ('revision', 'attachment')
				AND (
					( m.meta_key = '_thumbnail_id' AND m.meta_value = %s )
					OR ( m.meta_key = '_product_image_gallery' AND FIND_IN_SET( %s, m.meta_value ) )
					OR ( ( m.meta_value = %s OR m.meta_value LIKE %s ) AND EXISTS (
						SELECT 1 FROM {$wpdb->postmeta} r WHERE r.post_id = m.post_id AND r.meta_key = CONCAT( '_', m.meta_key ) AND r.meta_value IN ({$media_field_keys_sql})
					) )
				)
				LIMIT %d",
				$id,
				$id,
				$id,
				$id_as_quoted_text_pattern,
				self::MOST_PLACES_OF_USE_LISTED
			)
		);
		$in_text  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_status IN ({$fixed_post_statuses_sql}) AND post_type NOT IN ('revision', 'attachment')
				AND ( post_content LIKE %s OR post_content LIKE %s OR ( %s <> '' AND post_content LIKE %s ) )
				LIMIT %d",
				'%' . $wpdb->esc_like( 'wp-image-' . $id . '"' ) . '%',
				'%' . $wpdb->esc_like( '"id":' . $id . ',' ) . '%',
				$file_name_without_extension,
				'%' . $wpdb->esc_like( '/' . $file_name_without_extension . '.' ) . '%',
				self::MOST_PLACES_OF_USE_LISTED
			)
		);
		$options  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT o.option_name FROM {$wpdb->options} o
				INNER JOIN {$wpdb->options} r ON r.option_name = CONCAT( '_', o.option_name ) AND r.option_value IN ({$media_field_keys_sql})
				WHERE ( o.option_value = %s OR o.option_value LIKE %s ) LIMIT %d",
				$id,
				$id_as_quoted_text_pattern,
				self::MOST_PLACES_OF_USE_LISTED
			)
		);
		// phpcs:enable

		$used = array();
		foreach ( array_unique( array_merge( $post_ids, $in_text ) ) as $post_id ) {
			$used[] = array(
				'kind'       => 'entry',
				'id'         => (int) $post_id,
				'title'      => FieldValues::post_label( (int) $post_id ),
				'collection' => get_post_type( (int) $post_id ),
			);
		}
		$listed = array_column( $used, 'id' );
		foreach ( $this->staged_usage( $attachment_id ) as $waiting ) {
			if ( 'single' === $waiting['kind'] || ! in_array( $waiting['id'], $listed, true ) ) {
				$used[] = $waiting;
			}
		}
		if ( $options ) {
			$used[] = array(
				'kind'       => 'single',
				'id'         => '',
				'title'      => __( 'Site settings', 'collections-dashboard' ),
				'collection' => null,
			);
		}
		return array_slice( (array) apply_filters( 'wpcollections_media_usage', $used, $attachment_id ), 0, self::MOST_PLACES_OF_USE_LISTED );
	}

	private function staged_usage( int $attachment_id ): array {
		global $wpdb;
		$id                              = (string) $attachment_id;
		$serialized_id_as_number_pattern = '%' . $wpdb->esc_like( 'i:' . $id . ';' ) . '%';
		$serialized_id_as_text_pattern   = '%' . $wpdb->esc_like( '"' . $id . '"' ) . '%';
		$image_tag_pattern               = '%' . $wpdb->esc_like( 'wp-image-' . $id ) . '%';
		$post_ids                        = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT m.post_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = %s AND p.post_status <> 'trash' AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s ) LIMIT %d",
				StagedChanges::POST_META,
				$serialized_id_as_number_pattern,
				$serialized_id_as_text_pattern,
				$image_tag_pattern,
				self::MOST_PLACES_OF_USE_LISTED
			)
		);
		$used                            = array();
		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;
			$fields  = $this->detector->fields( (string) get_post_type( $post_id ), $post_id );
			if ( $this->staged_values_use_file( $fields, $this->staged->get( 'entry', (string) $post_id ), $attachment_id ) ) {
				$used[] = array(
					'kind'       => 'entry',
					'id'         => $post_id,
					'title'      => FieldValues::post_label( $post_id ),
					'collection' => get_post_type( $post_id ),
					'waiting'    => true,
				);
			}
		}
		foreach ( $this->staged->singles() as $slug => $staged ) {
			if ( $this->staged_values_use_file( $this->detector->single_fields( (string) $slug ), $staged, $attachment_id ) ) {
				$used[] = array(
					'kind'       => 'single',
					'id'         => (string) $slug,
					'title'      => __( 'Site settings', 'collections-dashboard' ),
					'collection' => null,
					'waiting'    => true,
				);
			}
		}
		return $used;
	}

	private function staged_values_use_file( array $fields, ?array $staged, int $attachment_id ): bool {
		$fields = array_column( $fields, null, 'id' );
		foreach ( (array) ( $staged['values'] ?? array() ) as $field_id => $value ) {
			if ( isset( $fields[ $field_id ] ) && self::holds( $fields[ $field_id ], $value, $attachment_id ) ) {
				return true;
			}
		}
		return false;
	}

	public static function holds( array $field, mixed $value, int $attachment_id ): bool {
		$sub_fields_hold_the_file = static function ( array $sub_fields, mixed $row ) use ( $attachment_id ): bool {
			foreach ( $sub_fields as $sub_field ) {
				if ( is_array( $row ) && self::holds( $sub_field, $row[ $sub_field['key'] ] ?? null, $attachment_id ) ) {
					return true;
				}
			}
			return false;
		};
		$rows                     = is_array( $value ) ? array_filter( $value, 'is_array' ) : array();
		return match ( $field['type'] ?? '' ) {
			'image', 'file' => is_scalar( $value ) && (string) $attachment_id === (string) $value,
			'gallery' => is_array( $value ) && in_array( (string) $attachment_id, array_map( 'strval', array_filter( $value, 'is_scalar' ) ), true ),
			'wysiwyg' => is_string( $value ) && str_contains( $value, 'wp-image-' . $attachment_id . '"' ),
			'group' => $sub_fields_hold_the_file( (array) ( $field['subFields'] ?? array() ), $value ),
			'repeater' => (bool) array_filter( $rows, static fn( array $row ) => $sub_fields_hold_the_file( (array) ( $field['subFields'] ?? array() ), $row ) ),
			'flexible_content' => (bool) array_filter(
				$rows,
				static function ( array $row ) use ( $field, $sub_fields_hold_the_file ): bool {
					$layouts = array_column( (array) ( $field['layouts'] ?? array() ), null, 'name' );
					return $sub_fields_hold_the_file( (array) ( $layouts[ $row['acf_fc_layout'] ?? '' ]['subFields'] ?? array() ), $row );
				}
			),
			default => false,
		};
	}

	private static function acf_media_field_keys(): array {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return array();
		}
		$keys    = array();
		$collect = static function ( array $fields ) use ( &$collect, &$keys ): void {
			foreach ( $fields as $field ) {
				if ( in_array( $field['type'] ?? '', array( 'image', 'file', 'gallery' ), true ) ) {
					$keys[] = (string) $field['key'];
				}
				$collect( (array) ( $field['sub_fields'] ?? array() ) );
				foreach ( (array) ( $field['layouts'] ?? array() ) as $layout ) {
					$collect( (array) ( $layout['sub_fields'] ?? array() ) );
				}
			}
		};
		foreach ( acf_get_field_groups() as $group ) {
			$collect( acf_get_fields( $group ) ?: array() );
		}
		return array_values( array_unique( $keys ) );
	}

	public function delete( int $attachment_id ): bool|\WP_Error {
		$found = $this->allowed_attachment_or_error( $attachment_id, 'remove' );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( $this->usage( $attachment_id ) ) {
			return new \WP_Error( 'wpcollections_media_used', __( 'This file is still used. Remove it from those places first.', 'collections-dashboard' ), array( 'status' => 409 ) );
		}
		return wp_delete_attachment( $attachment_id, true ) ? true : new \WP_Error( 'wpcollections_media', __( 'The file could not be removed.', 'collections-dashboard' ), array( 'status' => 500 ) );
	}

	public function delete_many( array $attachment_ids ): array {
		$removed = array();
		$kept    = array();
		foreach ( array_unique( array_map( 'intval', $attachment_ids ) ) as $attachment_id ) {
			$file   = get_attached_file( $attachment_id );
			$name   = $file ? wp_basename( $file ) : (string) $attachment_id;
			$result = $this->delete( $attachment_id );
			if ( true === $result ) {
				$removed[] = $attachment_id;
			} else {
				$kept[] = array(
					'id'       => $attachment_id,
					'fileName' => $name,
					'reason'   => is_wp_error( $result ) ? $result->get_error_message() : '',
				);
			}
		}
		return array(
			'removed' => $removed,
			'kept'    => $kept,
		);
	}

	public function replace( int $attachment_id, array $upload, string $handler = 'wp_handle_upload' ): array|\WP_Error {
		$found = $this->allowed_attachment_or_error( $attachment_id, 'edit' );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$old_file  = (string) get_attached_file( $attachment_id );
		$was_image = wp_attachment_is_image( $attachment_id );
		$checked   = wp_check_filetype_and_ext( $upload['tmp_name'] ?? '', $upload['name'] ?? '' );
		$type      = (string) ( $checked['type'] ?: '' );
		if ( '' === $type ) {
			return new \WP_Error( 'wpcollections_upload', __( 'This kind of file is not allowed on this site.', 'collections-dashboard' ), array( 'status' => 422 ) );
		}
		if ( str_starts_with( $type, 'image/' ) !== $was_image ) {
			return new \WP_Error(
				'wpcollections_upload',
				$was_image ? __( 'Replace an image with another image.', 'collections-dashboard' ) : __( 'Replace this file with a file that is not an image.', 'collections-dashboard' ),
				array( 'status' => 422 )
			);
		}

		$moved = 'wp_handle_sideload' === $handler ? wp_handle_sideload( $upload, array( 'test_form' => false ) ) : wp_handle_upload( $upload, array( 'test_form' => false ) );
		if ( isset( $moved['error'] ) ) {
			return new \WP_Error( 'wpcollections_upload', $moved['error'], array( 'status' => 422 ) );
		}

		self::remove_old_file_and_sizes( $attachment_id, $old_file );

		$new_file           = $moved['file'];
		$has_same_extension = strtolower( pathinfo( $new_file, PATHINFO_EXTENSION ) ) === strtolower( pathinfo( $old_file, PATHINFO_EXTENSION ) );
		$original           = wp_get_original_image_path( $attachment_id ) ?: $old_file;
		if ( $has_same_extension && $original && ! file_exists( $original ) && @rename( $new_file, $original ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.rename_rename
			$new_file = $original;
		}

		update_attached_file( $attachment_id, $new_file );
		wp_update_post(
			array(
				'ID'             => $attachment_id,
				'post_mime_type' => $moved['type'],
			)
		);
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $new_file ) );
		clean_post_cache( $attachment_id );
		return FieldValues::describe_media( $attachment_id );
	}

	private static function remove_old_file_and_sizes( int $attachment_id, string $old_file ): void {
		$metadata = wp_get_attachment_metadata( $attachment_id );
		$backups  = get_post_meta( $attachment_id, '_wp_attachment_backup_sizes', true );
		wp_delete_attachment_files( $attachment_id, is_array( $metadata ) ? $metadata : array(), is_array( $backups ) ? $backups : array(), $old_file );
		delete_post_meta( $attachment_id, '_wp_attachment_backup_sizes' );
	}

	private function allowed_attachment_or_error( int $attachment_id, string $action ): bool|\WP_Error {
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new \WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'collections-dashboard' ), array( 'status' => 404 ) );
		}
		$allowed = 'remove' === $action ? $this->permissions->can_remove_media( $attachment_id ) : $this->permissions->can_edit_media( $attachment_id );
		return $allowed ? true : Permissions::forbidden();
	}
}
