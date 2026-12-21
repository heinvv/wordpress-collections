<?php

namespace WordPressCollections;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class RestController {

	public const NAMESPACE = 'wordpress-collections/v1';

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Entries $entries,
		private Permissions $permissions,
		private Media $media
	) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$item = '(?P<kind>entry|single)/(?P<id>[\w\-.]+)';

		$this->route( 'GET', '/start', 'start' );
		$this->route( 'GET', '/collections/(?P<collection>[\w-]+)', 'collection' );
		$this->route( 'GET', '/collections/(?P<collection>[\w-]+)/entries', 'list_entries' );
		$this->route( 'POST', '/collections/(?P<collection>[\w-]+)/entries', 'create_entry' );
		$this->route( 'GET', '/items/' . $item, 'read_item' );
		$this->route( 'PUT', '/items/' . $item, 'save_item' );
		$this->route( 'DELETE', '/items/' . $item, 'trash_item' );
		$this->route( 'GET', '/changes', 'review' );
		$this->route( 'DELETE', '/changes/' . $item, 'discard' );
		$this->route( 'POST', '/changes/publish', 'publish' );
		$this->route( 'GET', '/choices', 'choices' );
		$this->route( 'GET', '/media', 'list_media' );
		$this->route( 'POST', '/media', 'upload_media' );
		$this->route( 'PUT', '/media/(?P<id>\d+)', 'describe_media' );
		$this->route( 'DELETE', '/media/(?P<id>\d+)', 'delete_media' );
		$this->route( 'GET', '/media/(?P<id>\d+)/usage', 'media_usage' );
		$this->route( 'POST', '/media/(?P<id>\d+)/file', 'replace_media' );

		$this->route( 'GET', '/setup', 'setup', Role::ADMINISTER );
		$this->route( 'PUT', '/setup/address', 'save_address', Role::ADMINISTER );
		$this->route( 'GET', '/setup/(?P<collection>[\w\-.:]+)', 'setup_collection', Role::ADMINISTER );
		$this->route( 'PUT', '/setup/(?P<collection>[\w\-.:]+)', 'save_setup_collection', Role::ADMINISTER );
	}

	private function route( string $method, string $path, string $callback, string $capability = Role::ACCESS ): void {
		register_rest_route(
			self::NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'callback'            => array( $this, $callback ),
				'permission_callback' => static fn() => current_user_can( $capability ),
			)
		);
	}

	private static function not_found(): WP_Error {
		return new WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'wordpress-collections' ), array( 'status' => 404 ) );
	}

	public function start(): array {
		$user = wp_get_current_user();
		return array(
			'siteName'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'siteUrl'      => home_url( '/' ),
			'icon'         => get_site_icon_url( 96 ) ?: null,
			'address'      => preg_replace( '#^https?://#', '', $this->settings->url() ),
			'person'       => array(
				'name'  => $user->display_name,
				'email' => $user->user_email,
				'role'  => self::role_name( $user ),
			),
			'canAdminister' => current_user_can( Role::ADMINISTER ),
			'permissionsUrl' => AdminMenu::permissions_url(),
			'hasAcf'       => FieldDetector::has_acf(),
			'collections'  => array_map( fn( array $collection ) => $collection + array(
					'canCreate'  => $this->permissions->can_create( $collection['name'] ),
					'canPublish' => $this->permissions->can_publish_in( $collection['name'] ),
				), $this->detector->collections() ),
			'singles'      => array_values(
				array_map(
					static fn( array $single ) => array_diff_key( $single, array( 'postId' => 1, 'capability' => 1 ) ),
					array_filter( $this->detector->singles(), fn( array $single ) => $this->permissions->can( 'read', 'single', $single['name'] ) )
				)
			),
			'mediaCount'   => array_sum( array_map( 'intval', array_diff_key( (array) wp_count_attachments(), array( 'trash' => 1 ) ) ) ),
			'waiting'      => $this->entries->waiting_count(),
			'uploadLimit'  => wp_max_upload_size(),
			'canUpload'    => $this->permissions->can_upload(),
		);
	}

	/** The name of the person's role as WordPress shows it, such as Editor. */
	private static function role_name( \WP_User $user ): string {
		if ( current_user_can( Role::ADMINISTER ) ) {
			return translate_user_role( 'Administrator' );
		}
		$names = wp_roles()->get_names();
		$role  = in_array( Role::NAME, $user->roles, true ) ? Role::NAME : ( $user->roles[0] ?? '' );
		return isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : '';
	}

	private function has_collection( string $collection ): bool {
		return in_array( $collection, $this->entries->enabled_post_types(), true );
	}

	public function collection( WP_REST_Request $request ): array|WP_Error {
		$name = $request['collection'];
		if ( ! $this->has_collection( $name ) ) {
			return self::not_found();
		}
		$fields  = $this->detector->fields( $name );
		$filters = array();
		foreach ( $fields as $field ) {
			if ( ! $field['filterable'] || ! ( $field['inList'] || $field['inForm'] ) || 'wordpress' === $field['source'] ) {
				continue;
			}
			$choices = match ( $field['type'] ) {
				'terms' => $this->term_choices( $field['taxonomy'] ),
				'true_false' => array(
					array(
						'value' => '1',
						'label' => __( 'Yes', 'wordpress-collections' ),
					),
					array(
						'value' => '0',
						'label' => __( 'No', 'wordpress-collections' ),
					),
				),
				default => $field['choices'] ?? array(),
			};
			if ( $choices ) {
				$filters[] = array(
					'id'      => $field['id'],
					'label'   => $field['label'],
					'choices' => $choices,
				);
			}
		}
		return array(
			'name'      => $name,
			'fields'    => array_values( array_filter( $fields, static fn( array $field ) => $field['inForm'] ) ),
			'columns'   => array_values( array_filter( $fields, static fn( array $field ) => $field['inList'] ) ),
			'filters'   => $filters,
			'hasImages' => null !== $this->entries->image_field( $fields ),
		);
	}

	private function term_choices( string $taxonomy ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		return is_wp_error( $terms ) ? array() : array_map(
			static fn( \WP_Term $term ) => array(
				'value' => (string) $term->term_id,
				'label' => wp_specialchars_decode( $term->name ),
			),
			$terms
		);
	}

	public function list_entries( WP_REST_Request $request ): array|WP_Error {
		return $this->has_collection( $request['collection'] )
			? $this->entries->list( $request['collection'], $request->get_query_params() )
			: self::not_found();
	}

	public function create_entry( WP_REST_Request $request ): array|WP_Error {
		return $this->has_collection( $request['collection'] )
			? $this->entries->create( $request['collection'], (array) ( $request->get_json_params()['values'] ?? array() ) )
			: self::not_found();
	}

	public function read_item( WP_REST_Request $request ): array|WP_Error {
		return $this->entries->is_available( $request['kind'], $request['id'] )
			? $this->entries->detail( $request['kind'], $request['id'] )
			: self::not_found();
	}

	public function save_item( WP_REST_Request $request ): array|WP_Error {
		return $this->entries->is_available( $request['kind'], $request['id'] )
			? $this->entries->save( $request['kind'], $request['id'], (array) ( $request->get_json_params()['values'] ?? array() ) )
			: self::not_found();
	}

	public function trash_item( WP_REST_Request $request ): array|WP_Error {
		if ( 'entry' !== $request['kind'] || ! $this->entries->is_available( 'entry', $request['id'] ) ) {
			return self::not_found();
		}
		$result = $this->entries->trash( (int) $request['id'] );
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}

	public function review(): array {
		return $this->entries->review();
	}

	public function discard( WP_REST_Request $request ): array|WP_Error {
		if ( ! $this->entries->is_available( $request['kind'], $request['id'] ) ) {
			return self::not_found();
		}
		$result = $this->entries->discard( $request['kind'], $request['id'] );
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}

	public function publish( WP_REST_Request $request ): array {
		$body    = $request->get_json_params();
		$results = array();
		foreach ( (array) ( $body['items'] ?? array() ) as $item ) {
			$kind = (string) ( $item['kind'] ?? '' );
			$id   = (string) ( $item['id'] ?? '' );
			if ( ! in_array( $kind, array( 'entry', 'single' ), true ) || ! $this->entries->is_available( $kind, $id ) ) {
				continue;
			}
			$results[] = array(
				'kind' => $kind,
				'id'   => $id,
			) + $this->entries->publish( $kind, $id, ! empty( $body['overwrite'] ) );
		}
		return $results;
	}

	/** Options for a field that points to entries, terms or people. */
	public function choices( WP_REST_Request $request ): array|WP_Error {
		$field  = $this->find_field( (string) $request['field'] );
		$search = sanitize_text_field( (string) ( $request['search'] ?? '' ) );
		if ( ! $field ) {
			return self::not_found();
		}
		switch ( $field['type'] ) {
			case 'terms':
			case 'taxonomy':
				$terms = get_terms(
					array(
						'taxonomy'   => $field['taxonomy'],
						'hide_empty' => false,
						'search'     => $search,
						'number'     => 100,
					)
				);
				return is_wp_error( $terms ) ? array() : array_map(
					static fn( \WP_Term $term ) => array(
						'id'    => $term->term_id,
						'label' => wp_specialchars_decode( $term->name ),
						'hint'  => $term->parent ? wp_specialchars_decode( get_term( $term->parent )->name ) : '',
					),
					$terms
				);
			case 'user':
				$users = get_users(
					array(
						'search'         => '*' . $search . '*',
						'search_columns' => array( 'display_name' ),
						'role__in'       => $field['roles'] ?? array(),
						'number'         => 30,
						'orderby'        => 'display_name',
					)
				);
				return array_map(
					static fn( \WP_User $user ) => array(
						'id'    => $user->ID,
						'label' => $user->display_name,
						'hint'  => '',
					),
					$users
				);
			case 'post_object':
			case 'relationship':
			case 'page_link':
				$posts = get_posts(
					array(
						'post_type'        => $field['postTypes'],
						'post_status'      => array( 'publish', 'private', 'draft', 'future' ),
						's'                => $search,
						'numberposts'      => 30,
						'orderby'          => '' === $search ? 'title' : 'relevance',
						'order'            => 'ASC',
						'suppress_filters' => false,
					)
				);
				return array_map(
					static fn( \WP_Post $post ) => array(
						'id'    => $post->ID,
						'label' => FieldValues::post_label( $post->ID ),
						'hint'  => get_post_type_object( $post->post_type )->labels->singular_name,
					),
					$posts
				);
		}
		return self::not_found();
	}

	/** Finds a field, also inside repeaters, but only among fields this person can open. */
	private function find_field( string $key ): ?array {
		$search = static function ( array $fields ) use ( &$search, $key ): ?array {
			foreach ( $fields as $field ) {
				if ( $field['key'] === $key ) {
					return $field;
				}
				$nested = $field['subFields'] ?? array();
				foreach ( $field['layouts'] ?? array() as $layout ) {
					$nested = array_merge( $nested, $layout['subFields'] );
				}
				$found = $nested ? $search( $nested ) : null;
				if ( $found ) {
					return $found;
				}
			}
			return null;
		};
		$sets = array();
		foreach ( $this->entries->enabled_post_types() as $post_type ) {
			$sets[] = $this->detector->fields( $post_type );
		}
		foreach ( $this->detector->singles() as $single ) {
			$sets[] = $this->detector->single_fields( $single['name'] );
		}
		foreach ( $sets as $fields ) {
			$found = $search( array_filter( $fields, static fn( array $field ) => $field['inForm'] ) );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	}

	public function list_media( WP_REST_Request $request ): array {
		$arguments = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 40,
			'paged'          => max( 1, (int) $request['page'] ),
			's'              => sanitize_text_field( (string) ( $request['search'] ?? '' ) ),
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
		);
		if ( 'image' === $request['kind'] ) {
			$arguments['post_mime_type'] = 'image';
		}
		$query = new \WP_Query( $arguments );
		return array(
			'files' => array_values( array_filter( array_map( static fn( \WP_Post $post ) => FieldValues::describe_media( $post->ID ), $query->posts ) ) ),
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		);
	}

	public function upload_media( WP_REST_Request $request ): array|WP_Error {
		if ( ! $this->permissions->can_upload() ) {
			return Permissions::forbidden();
		}
		if ( empty( $request->get_file_params()['file'] ) ) {
			return new WP_Error( 'wpcollections_upload', __( 'No file arrived. It may be too large for this site.', 'wordpress-collections' ), array( 'status' => 422 ) );
		}
		if ( in_array( $request->get_file_params()['file']['error'] ?? 0, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			return new WP_Error(
				'wpcollections_upload',
				/* translators: %s: size such as 2 MB */
				sprintf( __( 'This file is too large. The most this site accepts is %s.', 'wordpress-collections' ), size_format( wp_max_upload_size() ) ),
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
		return FieldValues::describe_media( $attachment_id );
	}

	public function describe_media( WP_REST_Request $request ): array|WP_Error {
		return $this->media->update( (int) $request['id'], (array) $request->get_json_params() );
	}

	public function delete_media( WP_REST_Request $request ): array|WP_Error {
		$result = $this->media->delete( (int) $request['id'] );
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}

	public function media_usage( WP_REST_Request $request ): array|WP_Error {
		$attachment_id = (int) $request['id'];
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return self::not_found();
		}
		return array( 'usedIn' => $this->media->usage( $attachment_id ) );
	}

	public function replace_media( WP_REST_Request $request ): array|WP_Error {
		$upload = $request->get_file_params()['file'] ?? null;
		if ( ! is_array( $upload ) || UPLOAD_ERR_OK !== ( $upload['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'wpcollections_upload', __( 'No file arrived. It may be too large for this site.', 'wordpress-collections' ), array( 'status' => 422 ) );
		}
		return $this->media->replace( (int) $request['id'], $upload );
	}

	public function setup(): array {
		return array(
			'path'        => $this->settings->path(),
			'homeUrl'     => preg_replace( '#^https?://#', '', home_url( '/' ) ),
			'collections' => $this->detector->collections( true ),
			'singles'     => array_map(
				static fn( array $single ) => array(
					'name'    => 'options:' . $single['name'],
					'label'   => $single['label'],
					'enabled' => $single['enabled'],
				),
				$this->detector->singles( true )
			),
		);
	}

	private function setup_fields( string $collection ): ?array {
		if ( str_starts_with( $collection, 'options:' ) ) {
			$slug = substr( $collection, 8 );
			return in_array( $slug, array_column( $this->detector->singles( true ), 'name' ), true ) ? $this->detector->single_fields( $slug ) : null;
		}
		return isset( $this->detector->post_types()[ $collection ] ) ? $this->detector->fields( $collection ) : null;
	}

	public function setup_collection( WP_REST_Request $request ): array|WP_Error {
		$fields = $this->setup_fields( $request['collection'] );
		if ( null === $fields ) {
			return self::not_found();
		}
		return array(
			'name'    => $request['collection'],
			'enabled' => $this->detector->is_enabled( $request['collection'] ),
			'fields'  => $fields,
		);
	}

	public function save_setup_collection( WP_REST_Request $request ): array|WP_Error {
		$fields = $this->setup_fields( $request['collection'] );
		if ( null === $fields ) {
			return self::not_found();
		}
		$body  = $request->get_json_params();
		$known = array_column( $fields, 'id' );
		$this->settings->save_collection(
			$request['collection'],
			! empty( $body['enabled'] ),
			array_intersect_key( (array) ( $body['fields'] ?? array() ), array_flip( $known ) )
		);
		return array( 'done' => true );
	}

	public function save_address( WP_REST_Request $request ): array|WP_Error {
		$result = $this->settings->save_path( (string) ( $request->get_json_params()['path'] ?? '' ) );
		return is_wp_error( $result ) ? $result : array(
			'path' => $this->settings->path(),
			'url'  => $this->settings->url(),
		);
	}
}
