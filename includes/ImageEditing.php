<?php

namespace CollectionsDashboard;

final class ImageEditing {

	private const BACKUP_SIZES_META = '_wp_attachment_backup_sizes';

	public function __construct( private Permissions $permissions ) {}

	public function edit( int $attachment_id, array $edit ): array|\WP_Error {
		$found = $this->editable_image_or_error( $attachment_id );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$file   = (string) get_attached_file( $attachment_id );
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return self::failed( $editor );
		}

		$degrees_clockwise = ( (int) ( $edit['rotate'] ?? 0 ) % 360 + 360 ) % 360;
		if ( in_array( $degrees_clockwise, array( 90, 180, 270 ), true ) ) {
			$degrees_counter_clockwise = 360 - $degrees_clockwise;
			$result                    = $editor->rotate( $degrees_counter_clockwise );
			if ( is_wp_error( $result ) ) {
				return self::failed( $result );
			}
		}
		if ( ! empty( $edit['flipH'] ) || ! empty( $edit['flipV'] ) ) {
			$flip_upside_down   = ! empty( $edit['flipV'] );
			$flip_left_to_right = ! empty( $edit['flipH'] );
			$result             = $editor->flip( $flip_upside_down, $flip_left_to_right );
			if ( is_wp_error( $result ) ) {
				return self::failed( $result );
			}
		}
		if ( is_array( $edit['crop'] ?? null ) ) {
			$size                      = $editor->get_size();
			$fraction_of_rotated_image = static fn( string $key ) => min( 1, max( 0, (float) ( $edit['crop'][ $key ] ?? 0 ) ) );
			$x                         = (int) round( $fraction_of_rotated_image( 'x' ) * $size['width'] );
			$y                         = (int) round( $fraction_of_rotated_image( 'y' ) * $size['height'] );
			$w                         = (int) round( $fraction_of_rotated_image( 'width' ) * $size['width'] );
			$h                         = (int) round( $fraction_of_rotated_image( 'height' ) * $size['height'] );
			$w                         = min( $w, $size['width'] - $x );
			$h                         = min( $h, $size['height'] - $y );
			if ( $w < 1 || $h < 1 ) {
				return new \WP_Error( 'wpcollections_image_edit', __( 'The part to keep is empty. Draw a larger frame.', 'collections-dashboard' ), array( 'status' => 422 ) );
			}
			if ( $w < $size['width'] || $h < $size['height'] ) {
				$result = $editor->crop( $x, $y, $w, $h );
				if ( is_wp_error( $result ) ) {
					return self::failed( $result );
				}
			}
		}
		$width = (int) ( $edit['width'] ?? 0 );
		if ( $width > 0 && $width < $editor->get_size()['width'] ) {
			$result = $editor->resize( $width, null );
			if ( is_wp_error( $result ) ) {
				return self::failed( $result );
			}
		}

		$info                        = pathinfo( $file );
		$file_name_without_timestamp = preg_replace( '/-e\d{13}$/', '', $info['filename'] );
		$new_file                    = path_join( $info['dirname'], $file_name_without_timestamp . '-e' . (int) round( microtime( true ) * 1000 ) . '.' . $info['extension'] );
		$saved                       = $editor->save( $new_file );
		if ( is_wp_error( $saved ) ) {
			return self::failed( $saved );
		}

		$backups = get_post_meta( $attachment_id, self::BACKUP_SIZES_META, true );
		$backups = is_array( $backups ) ? $backups : array();
		if ( ! isset( $backups['full-orig'] ) ) {
			$metadata             = wp_get_attachment_metadata( $attachment_id );
			$backups['full-orig'] = array(
				'width'  => (int) ( $metadata['width'] ?? 0 ),
				'height' => (int) ( $metadata['height'] ?? 0 ),
				'file'   => wp_basename( $file ),
			);
			update_post_meta( $attachment_id, self::BACKUP_SIZES_META, $backups );
		}
		$this->use_file_with_new_sizes( $attachment_id, $saved['path'] );
		return FieldValues::describe_media( $attachment_id );
	}

	public function restore( int $attachment_id ): array|\WP_Error {
		$found = $this->editable_image_or_error( $attachment_id );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$backups  = get_post_meta( $attachment_id, self::BACKUP_SIZES_META, true );
		$original = is_array( $backups ) ? (string) ( $backups['full-orig']['file'] ?? '' ) : '';
		$path     = $original ? path_join( dirname( (string) get_attached_file( $attachment_id ) ), $original ) : '';
		if ( ! $path || ! file_exists( $path ) ) {
			return new \WP_Error( 'wpcollections_image_edit', __( 'There is no original to bring back.', 'collections-dashboard' ), array( 'status' => 409 ) );
		}
		unset( $backups['full-orig'] );
		$backups ? update_post_meta( $attachment_id, self::BACKUP_SIZES_META, $backups ) : delete_post_meta( $attachment_id, self::BACKUP_SIZES_META );
		$this->use_file_with_new_sizes( $attachment_id, $path );
		return FieldValues::describe_media( $attachment_id );
	}

	public static function has_original( int $attachment_id ): bool {
		$backups = get_post_meta( $attachment_id, self::BACKUP_SIZES_META, true );
		return is_array( $backups ) && isset( $backups['full-orig'] );
	}

	private function use_file_with_new_sizes( int $attachment_id, string $path ): void {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		update_attached_file( $attachment_id, $path );
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $path ) );
		self::touch_modified_time( $attachment_id );
	}

	private static function touch_modified_time( int $attachment_id ): void {
		wp_update_post( array( 'ID' => $attachment_id ) );
	}

	private function editable_image_or_error( int $attachment_id ): bool|\WP_Error {
		if ( 'attachment' !== get_post_type( $attachment_id ) || ! wp_attachment_is_image( $attachment_id ) ) {
			return new \WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'collections-dashboard' ), array( 'status' => 404 ) );
		}
		return $this->permissions->can_edit_media( $attachment_id ) ? true : Permissions::forbidden();
	}

	private static function failed( \WP_Error $error ): \WP_Error {
		return new \WP_Error( 'wpcollections_image_edit', $error->get_error_message(), array( 'status' => 422 ) );
	}
}
