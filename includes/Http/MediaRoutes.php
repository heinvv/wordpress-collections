<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\ImageEditing;
use CollectionsDashboard\Media;
use CollectionsDashboard\MediaLibrary;
use CollectionsDashboard\Permissions;

/** The media library. */
final class MediaRoutes extends Routes {

	private MediaLibrary $library;

	private ImageEditing $editing;

	public function __construct(
		private Entries $entries,
		private Permissions $permissions,
		private Media $media,
		?MediaLibrary $library = null,
		?ImageEditing $editing = null
	) {
		$this->library = $library ?? new MediaLibrary();
		$this->editing = $editing ?? new ImageEditing( $permissions );
	}

	public function register(): void {
		$this->route( 'GET', '/media', array( $this, 'list_media' ) );
		$this->route( 'POST', '/media', array( $this, 'upload_media' ) );
		$this->route( 'PUT', '/media/(?P<id>\d+)', array( $this, 'describe_media' ) );
		$this->route( 'DELETE', '/media/(?P<id>\d+)', array( $this, 'delete_media' ) );
		$this->route( 'POST', '/media/remove', array( $this, 'delete_many_media' ) );
		$this->route( 'POST', '/media/folder', array( $this, 'move_to_folder' ) );
		$this->route( 'GET', '/media/(?P<id>\d+)/usage', array( $this, 'media_usage' ) );
		$this->route( 'POST', '/media/(?P<id>\d+)/file', array( $this, 'replace_media' ) );
		$this->route( 'POST', '/media/(?P<id>\d+)/edit', array( $this, 'edit_image' ) );
		$this->route( 'POST', '/media/(?P<id>\d+)/restore', array( $this, 'restore_image' ) );
	}

	public function list_media( WP_REST_Request $request ): array {
		return $this->library->find(
			array(
				'search'     => $request['search'],
				'kind'       => $request['kind'],
				'month'      => $request['month'],
				'unattached' => ! empty( $request['unattached'] ),
				'mine'       => ! empty( $request['mine'] ),
				'folder'     => (int) $request['folder'],
				'page'       => $request['page'],
			)
		);
	}

	public function upload_media( WP_REST_Request $request ): array|WP_Error {
		if ( ! $this->permissions->can_upload() ) {
			return Permissions::forbidden();
		}
		if ( empty( $request->get_file_params()['file'] ) ) {
			return new WP_Error( 'wpcollections_upload', __( 'No file arrived. It may be too large for this site.', 'collections-dashboard' ), array( 'status' => 422 ) );
		}
		if ( in_array( $request->get_file_params()['file']['error'] ?? 0, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			return new WP_Error(
				'wpcollections_upload',
				/* translators: %s: size such as 2 MB */
				sprintf( __( 'This file is too large. The most this site accepts is %s.', 'collections-dashboard' ), size_format( wp_max_upload_size() ) ),
				array( 'status' => 422 )
			);
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// An upload from an entry is attached to it, as WordPress does: "Uploaded to".
		$post_id = absint( $request['post'] ?? 0 );
		if ( $post_id && ! ( $this->entries->is_available( 'entry', (string) $post_id ) && $this->permissions->can( 'edit', 'entry', (string) $post_id ) ) ) {
			$post_id = 0;
		}
		$attachment_id = media_handle_upload( 'file', $post_id );
		if ( is_wp_error( $attachment_id ) ) {
			return new WP_Error( 'wpcollections_upload', $attachment_id->get_error_message(), array( 'status' => 422 ) );
		}
		// Uploaded while a folder of a media folder plugin is open: into that folder.
		$folder = (int) ( $request['folder'] ?? 0 );
		if ( $folder && $this->library->folders()->exists( $folder ) ) {
			$this->library->folders()->move( array( $attachment_id ), $folder );
		}
		return FieldValues::describe_media( $attachment_id );
	}

	public function describe_media( WP_REST_Request $request ): array|WP_Error {
		return $this->media->update( (int) $request['id'], (array) $request->get_json_params() );
	}

	public function delete_media( WP_REST_Request $request ): array|WP_Error {
		return self::done( $this->media->delete( (int) $request['id'] ) );
	}

	/** Removes the files that nothing uses, and says which were kept and why. */
	public function delete_many_media( WP_REST_Request $request ): array {
		return $this->media->delete_many( array_slice( (array) ( $request['ids'] ?? array() ), 0, 200 ) );
	}

	/** Puts files in a folder of the media folder plugin, or in none with folder 0. */
	public function move_to_folder( WP_REST_Request $request ): array|WP_Error {
		$folders = $this->library->folders();
		$folder  = (int) ( $request['folder'] ?? 0 );
		if ( ! $folders->source() || ( $folder && ! $folders->exists( $folder ) ) ) {
			return self::not_found();
		}
		$ids = array_values( array_filter( array_map( 'intval', array_slice( (array) ( $request['ids'] ?? array() ), 0, 200 ) ), fn( int $id ) => 'attachment' === get_post_type( $id ) && $this->permissions->can_edit_media( $id ) ) );
		$folders->move( $ids, $folder );
		return array( 'moved' => $ids );
	}

	public function media_usage( WP_REST_Request $request ): array|WP_Error {
		$attachment_id = (int) $request['id'];
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return self::not_found();
		}
		return array( 'usedIn' => $this->media->usage( $attachment_id ) );
	}

	public function edit_image( WP_REST_Request $request ): array|WP_Error {
		return $this->editing->edit( (int) $request['id'], (array) $request->get_json_params() );
	}

	public function restore_image( WP_REST_Request $request ): array|WP_Error {
		return $this->editing->restore( (int) $request['id'] );
	}

	public function replace_media( WP_REST_Request $request ): array|WP_Error {
		$upload = $request->get_file_params()['file'] ?? null;
		if ( ! is_array( $upload ) || UPLOAD_ERR_OK !== ( $upload['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'wpcollections_upload', __( 'No file arrived. It may be too large for this site.', 'collections-dashboard' ), array( 'status' => 422 ) );
		}
		return $this->media->replace( (int) $request['id'], $upload );
	}
}
