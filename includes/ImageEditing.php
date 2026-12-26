<?php

namespace CollectionsDashboard;

/**
 * Rotating, flipping, cropping and scaling an image, the way WordPress's own image editor does it:
 * the edited image is saved as a new file next to the old one, the ID stays, and the original is
 * kept, so it can be brought back, here or in WordPress.
 */
final class ImageEditing {

	/** Where WordPress keeps the files an image had before it was edited. */
	private const BACKUP_META = '_wp_attachment_backup_sizes';

	public function __construct( private Permissions $permissions ) {}

	/**
	 * @param array $edit rotate (degrees clockwise: 90, 180 or 270), flipH (mirror left to right), flipV (upside down),
	 *                    crop (x, y, width and height as parts of the rotated image, 0 to 1), width (scale down to this width).
	 */
	public function edit( int $attachment_id, array $edit ): array|\WP_Error {
		$found = $this->find( $attachment_id );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$file   = (string) get_attached_file( $attachment_id );
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return self::failed( $editor );
		}

		$rotate = ( (int) ( $edit['rotate'] ?? 0 ) % 360 + 360 ) % 360;
		if ( in_array( $rotate, array( 90, 180, 270 ), true ) ) {
			// WordPress turns images counter-clockwise.
			$result = $editor->rotate( 360 - $rotate );
			if ( is_wp_error( $result ) ) {
				return self::failed( $result );
			}
		}
		if ( ! empty( $edit['flipH'] ) || ! empty( $edit['flipV'] ) ) {
			// WordPress's flip( $horz, $vert ) flips along an axis: along the vertical one mirrors left to right.
			$result = $editor->flip( ! empty( $edit['flipV'] ), ! empty( $edit['flipH'] ) );
			if ( is_wp_error( $result ) ) {
				return self::failed( $result );
			}
		}
		if ( is_array( $edit['crop'] ?? null ) ) {
			$size = $editor->get_size();
			$part = static fn( string $key ) => min( 1, max( 0, (float) ( $edit['crop'][ $key ] ?? 0 ) ) );
			$x    = (int) round( $part( 'x' ) * $size['width'] );
			$y    = (int) round( $part( 'y' ) * $size['height'] );
			$w    = (int) round( $part( 'width' ) * $size['width'] );
			$h    = (int) round( $part( 'height' ) * $size['height'] );
			$w    = min( $w, $size['width'] - $x );
			$h    = min( $h, $size['height'] - $y );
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

		// A new file, as WordPress names an edited image, so a browser or page cache never shows the old one.
		$info  = pathinfo( $file );
		$base  = preg_replace( '/-e\d{13}$/', '', $info['filename'] );
		$saved = $editor->save( path_join( $info['dirname'], $base . '-e' . (int) round( microtime( true ) * 1000 ) . '.' . $info['extension'] ) );
		if ( is_wp_error( $saved ) ) {
			return self::failed( $saved );
		}

		$backups = get_post_meta( $attachment_id, self::BACKUP_META, true );
		$backups = is_array( $backups ) ? $backups : array();
		if ( ! isset( $backups['full-orig'] ) ) {
			$metadata              = wp_get_attachment_metadata( $attachment_id );
			$backups['full-orig'] = array(
				'width'  => (int) ( $metadata['width'] ?? 0 ),
				'height' => (int) ( $metadata['height'] ?? 0 ),
				'file'   => wp_basename( $file ),
			);
			update_post_meta( $attachment_id, self::BACKUP_META, $backups );
		}
		$this->use_file( $attachment_id, $saved['path'] );
		return FieldValues::describe_media( $attachment_id );
	}

	/** Brings back the image as it was uploaded, before any edit. */
	public function restore( int $attachment_id ): array|\WP_Error {
		$found = $this->find( $attachment_id );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		$backups  = get_post_meta( $attachment_id, self::BACKUP_META, true );
		$original = is_array( $backups ) ? (string) ( $backups['full-orig']['file'] ?? '' ) : '';
		$path     = $original ? path_join( dirname( (string) get_attached_file( $attachment_id ) ), $original ) : '';
		if ( ! $path || ! file_exists( $path ) ) {
			return new \WP_Error( 'wpcollections_image_edit', __( 'There is no original to bring back.', 'collections-dashboard' ), array( 'status' => 409 ) );
		}
		unset( $backups['full-orig'] );
		$backups ? update_post_meta( $attachment_id, self::BACKUP_META, $backups ) : delete_post_meta( $attachment_id, self::BACKUP_META );
		$this->use_file( $attachment_id, $path );
		return FieldValues::describe_media( $attachment_id );
	}

	/** Whether the image was edited, so its original can be brought back. */
	public static function has_original( int $attachment_id ): bool {
		$backups = get_post_meta( $attachment_id, self::BACKUP_META, true );
		return is_array( $backups ) && isset( $backups['full-orig'] );
	}

	/** Makes a file the image's own, with all its sizes made again. */
	private function use_file( int $attachment_id, string $path ): void {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		update_attached_file( $attachment_id, $path );
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $path ) );
		// The new modified time makes browsers fetch the new sizes.
		wp_update_post( array( 'ID' => $attachment_id ) );
	}

	private function find( int $attachment_id ): bool|\WP_Error {
		if ( 'attachment' !== get_post_type( $attachment_id ) || ! wp_attachment_is_image( $attachment_id ) ) {
			return new \WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'collections-dashboard' ), array( 'status' => 404 ) );
		}
		return $this->permissions->can_edit_media( $attachment_id ) ? true : Permissions::forbidden();
	}

	private static function failed( \WP_Error $error ): \WP_Error {
		return new \WP_Error( 'wpcollections_image_edit', $error->get_error_message(), array( 'status' => 422 ) );
	}
}
