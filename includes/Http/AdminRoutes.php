<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\AdminMenu;
use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\People;
use CollectionsDashboard\RestController;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;
use CollectionsDashboard\Sources\SeoPlugins;

/**
 * The settings screens in wp-admin: Setup, Permissions and Appearance. Only administrators
 * of Collections get here. The rules live in SetupAdmin, Roles, People and Appearance.
 */
final class AdminRoutes extends Routes {

	private const ROLE = '(?P<role>[a-z0-9_-]+)';

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private SetupAdmin $setup,
		private People $people,
		private Roles $roles,
		private AppearanceAdmin $appearance
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/setup', array( $this, 'setup' ) );
		$this->admin_route( 'PUT', '/admin/setup/address', array( $this, 'save_address' ) );
		$this->admin_route( 'GET', '/admin/setup/(?P<name>[\w:-]+)', array( $this, 'setup_collection' ) );
		$this->admin_route( 'GET', '/admin/setup/(?P<name>[\w-]+)/entries/(?P<id>\d+)', array( $this, 'setup_entry' ) );
		$this->admin_route( 'PUT', '/admin/setup/(?P<name>[\w:-]+)', array( $this, 'save_setup_collection' ) );

		$this->admin_route( 'GET', '/admin/permissions', array( $this, 'permissions' ) );
		$this->admin_route( 'PUT', '/admin/roles', array( $this, 'save_roles' ), true );
		$this->admin_route( 'POST', '/admin/roles', array( $this, 'add_role' ), true );
		$this->admin_route( 'GET', '/admin/roles/' . self::ROLE, array( $this, 'role' ) );
		$this->admin_route( 'PUT', '/admin/roles/' . self::ROLE, array( $this, 'save_role' ), true );
		$this->admin_route( 'DELETE', '/admin/roles/' . self::ROLE, array( $this, 'delete_role' ), true );
		$this->admin_route( 'POST', '/admin/people', array( $this, 'connect' ) );
		$this->admin_route( 'POST', '/admin/invitations', array( $this, 'invite' ) );
		$this->admin_route( 'DELETE', '/admin/people/(?P<user>\d+)', array( $this, 'disconnect' ) );

		$this->admin_route( 'GET', '/admin/appearance', array( $this, 'appearance' ) );
		$this->admin_route( 'PUT', '/admin/appearance', array( $this, 'save_appearance' ) );
		$this->admin_route( 'POST', '/admin/appearance/templates', array( $this, 'save_template' ) );
		$this->admin_route( 'DELETE', '/admin/appearance/templates/(?P<id>[a-z0-9-]+)', array( $this, 'delete_template' ) );
	}

	/** Like route(), for administrators of Collections; changing roles also needs WordPress's promote_users. */
	private function admin_route( string $method, string $path, callable $callback, bool $changes_roles = false ): void {
		register_rest_route(
			RestController::NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'callback'            => $callback,
				'permission_callback' => static fn() => current_user_can( Role::ADMINISTER ) && ( ! $changes_roles || current_user_can( 'promote_users' ) ),
			)
		);
	}

	/** The answer to a change: what to tell the person, or the problem. */
	private static function told( array $notice, array $more = array() ): array|WP_Error {
		if ( 'error' === $notice[0] ) {
			return new WP_Error( 'wpcollections_admin', $notice[1], array( 'status' => 422 ) );
		}
		return array(
			'message' => $notice[1],
			'kind'    => $notice[0],
		) + $more;
	}

	public function setup(): array {
		$items = array();
		foreach ( $this->setup->items() as $name => $item ) {
			$items[] = array(
				'name'      => $name,
				'label'   => $item['label'],
				'enabled' => $item['enabled'],
				'single'    => str_starts_with( $name, 'options:' ),
			);
		}
		return array(
			'path'  => $this->settings->path(),
			'url'   => $this->settings->url(),
			'home'  => preg_replace( '#^https?://#', '', home_url( '/' ) ),
			'items' => $items,
		);
	}

	public function save_address( WP_REST_Request $request ): array|WP_Error {
		$notice = $this->setup->save(
			array(
				'do'   => 'address',
				'path' => (string) $request['path'],
			)
		);
		return self::told( $notice, array( 'path' => $this->settings->path(), 'url' => $this->settings->url() ) );
	}

	public function setup_collection( WP_REST_Request $request ): array|WP_Error {
		$name  = (string) $request['name'];
		$items = $this->setup->items();
		if ( ! isset( $items[ $name ] ) ) {
			return self::not_found();
		}
		$fields = array();
		foreach ( $this->setup->fields_of( $name ) as $field ) {
			$own      = $field['defaultLabel'] ?? $field['label'];
			$fields[] = array(
				'id'       => $field['id'],
				'label'    => $own,
				'custom'   => $field['label'] === $own ? '' : $field['label'],
				'name'     => $field['name'],
				'source'   => $this->detector->source_label( $field['source'] ),
				'type'     => str_replace( '_', ' ', $field['type'] ),
				'readOnly' => ! $field['supported'],
				'inForm'   => $field['inForm'],
				'inList'   => $field['inList'],
				'listable' => $field['listable'],
				// A field on a tab of its own, such as SEO, stays on that tab.
				'place'    => isset( $field['tab'] ) ? (string) $field['tab'] : ( FieldDetector::is_aside( $field ) ? 'aside' : 'main' ),
				'fixed'    => 'core:post_title' === $field['id'],
				// The field group it comes from, such as an ACF field group, and which entries that is for.
				'group'    => (string) ( $field['group'] ?? '' ),
				'where'    => (string) ( $field['groupWhere'] ?? '' ),
			) + self::inside( $field );
		}
		return array(
			'name'    => $name,
			'label'     => $items[ $name ]['label'],
			'enabled'   => $items[ $name ]['enabled'],
			'single'  => str_starts_with( $name, 'options:' ),
			// Null when the SEO tab cannot be offered: no SEO plugin is active, or it has no box for this collection.
			'seo'       => $this->setup->offers_seo_tab( $name ) ? $this->settings->has_seo_tab( $name ) : null,
			// The SEO plugin whose fields are on the tab, for the switch.
			'seoPlugin' => SeoPlugins::label(),
			'fields'    => $fields,
			// Entries to show the form of, as each gets only the field groups that apply to it.
			'entries'   => str_starts_with( $name, 'options:' ) ? array() : $this->entries_of( $name ),
		);
	}

	/** How many entries Setup offers to show the form of. */
	private const SETUP_ENTRIES = 100;

	/** @return array<int, array{id: int, title: string}> */
	/**
	 * The fields inside a group, repeater or flexible content field, and the layouts of flexible content,
	 * with only what the Setup screen draws: their label, type and own fields.
	 */
	private static function inside( array $field, int $depth = 0 ): array {
		$inner = array();
		if ( $depth > 3 ) {
			return $inner;
		}
		$describe = static fn( array $sub_field ) => array(
			'label' => (string) $sub_field['label'],
			'type'  => str_replace( '_', ' ', (string) $sub_field['type'] ),
		) + self::inside( $sub_field, $depth + 1 );
		if ( ! empty( $field['subFields'] ) ) {
			$inner['subFields'] = array_map( $describe, $field['subFields'] );
		}
		if ( ! empty( $field['layouts'] ) ) {
			$inner['layouts'] = array_map(
				static fn( array $layout ) => array(
					'label'     => (string) $layout['label'],
					'subFields' => array_map( $describe, $layout['subFields'] ?? array() ),
				),
				$field['layouts']
			);
		}
		return $inner;
	}

	private function entries_of( string $post_type ): array {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => self::SETUP_ENTRIES,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'fields'         => 'ids',
			)
		);
		return array_map(
			static fn( int $id ) => array(
				'id'    => $id,
				'title' => '' === get_the_title( $id ) ? sprintf( /* translators: %d: an entry's ID */ __( 'Untitled (#%d)', 'collections-dashboard' ), $id ) : html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
			),
			array_map( 'intval', $ids )
		);
	}

	/**
	 * The fields one entry gets: ACF groups apply to some entries only, such as one page or
	 * one template, the same way the WordPress editor decides it.
	 */
	public function setup_entry( WP_REST_Request $request ): array|WP_Error {
		$name = (string) $request['name'];
		$id   = (int) $request['id'];
		if ( ! isset( $this->setup->items()[ $name ] ) || get_post_type( $id ) !== $name ) {
			return self::not_found();
		}
		return array(
			'id'     => $id,
			'fields' => array_column( $this->detector->fields( $name, $id ), 'id' ),
		);
	}

	/** Expects enabled, optionally seo, and fields in the order of the form, each with id, form, list, label and place. */
	public function save_setup_collection( WP_REST_Request $request ): array|WP_Error {
		$fields = array();
		foreach ( (array) ( $request['fields'] ?? array() ) as $field ) {
			if ( is_array( $field ) && is_string( $field['id'] ?? null ) ) {
				$fields[ $field['id'] ] = array(
					'form'  => ! empty( $field['form'] ),
					'list'  => ! empty( $field['list'] ),
					'label' => (string) ( $field['label'] ?? '' ),
					'place' => (string) ( $field['place'] ?? '' ),
				);
			}
		}
		$notice = $this->setup->save(
			array(
				'do'         => 'collection',
				'collection' => (string) $request['name'],
				'enabled'    => ! empty( $request['enabled'] ),
				'seo'        => isset( $request['seo'] ) ? ! empty( $request['seo'] ) : null,
				'order'      => array_keys( $fields ),
				'fields'     => $fields,
			)
		);
		return self::told( $notice );
	}

	public function permissions(): array {
		$roles = array_values(
			array_map(
				static fn( array $role ) => array(
					'name'      => $role['name'],
					'label'     => $role['label'],
					'people'    => $role['people'],
					'access'    => $role['access'],
					'dashboard' => $role['dashboard'],
					'fixed'     => $role['fixed'],
					'custom'    => $role['custom'],
				),
				$this->roles->all()
			)
		);
		$candidates = array_map(
			static fn( \WP_User $user ) => array(
				'id'    => $user->ID,
				'name'  => $user->display_name,
				'login' => $user->user_login,
			),
			get_users(
				array(
					'role__not_in' => array( Role::NAME, 'administrator' ),
					'orderby'      => 'display_name',
					'number'       => 500,
				)
			)
		);
		return array(
			'url'            => $this->settings->url(),
			'address'        => preg_replace( '#^https?://#', '', $this->settings->url() ),
			'roles'          => $roles,
			'people'         => array_values(
				array_map(
					static fn( array $person ) => $person + array( 'editUrl' => get_edit_user_link( $person['id'] ) ),
					$this->people->all()
				)
			),
			'candidates'     => $candidates,
			'canChangeRoles' => current_user_can( 'promote_users' ),
			'canCreateUsers' => current_user_can( 'create_users' ),
		);
	}

	/** Expects roles: the names of the roles that use Collections, and open: those that keep the WordPress dashboard. */
	public function save_roles( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->set_access(
			array_map( 'sanitize_key', (array) ( $request['access'] ?? array() ) ),
			array_map( 'sanitize_key', (array) ( $request['open'] ?? array() ) )
		);
		return self::told( AdminMenu::notice( 'roles', $result ) );
	}

	public function add_role( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->create( sanitize_text_field( (string) $request['label'] ), sanitize_key( (string) $request['basedOn'] ) );
		return self::told( AdminMenu::notice( 'add_role', $result ), is_string( $result ) ? array( 'role' => $result ) : array() );
	}

	public function role( WP_REST_Request $request ): array|WP_Error {
		$name = (string) $request['role'];
		$role = $this->roles->all()[ $name ] ?? null;
		if ( ! $role || $role['fixed'] ) {
			return self::not_found();
		}
		$object = get_role( $name );
		$groups = array();
		foreach ( Roles::capability_groups() as $group => $capabilities ) {
			$groups[] = array(
				'label'        => $group,
				'capabilities' => array_map(
					static fn( string $capability, string $label ) => array(
						'name'    => $capability,
						'label'   => $label,
						'granted' => (bool) $object?->has_cap( $capability ),
					),
					array_keys( $capabilities ),
					$capabilities
				),
			);
		}
		return array(
			'name'   => $name,
			'label'  => $role['label'],
			'custom' => $role['custom'],
			'people' => $role['people'],
			'groups' => $groups,
		);
	}

	public function save_role( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->set_capabilities( (string) $request['role'], array_map( 'sanitize_key', (array) ( $request['capabilities'] ?? array() ) ) );
		return self::told( AdminMenu::notice( 'role_caps', $result ) );
	}

	public function delete_role( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'delete_role', $this->roles->delete( (string) $request['role'] ) ) );
	}

	public function connect( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'connect', $this->people->connect( absint( $request['user'] ) ) ) );
	}

	public function invite( WP_REST_Request $request ): array|WP_Error {
		if ( ! current_user_can( 'create_users' ) ) {
			return new WP_Error( 'wpcollections_admin', __( 'You cannot add people to this site.', 'collections-dashboard' ), array( 'status' => 403 ) );
		}
		$result = $this->people->invite( sanitize_text_field( (string) $request['name'] ), sanitize_email( (string) $request['email'] ) );
		return self::told( AdminMenu::notice( 'invite', $result ) );
	}

	public function disconnect( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'disconnect', $this->people->disconnect( absint( $request['user'] ) ) ) );
	}

	public function appearance(): array {
		$stored  = Appearance::stored();
		$presets = array();
		foreach ( Appearance::preset_details() as $name => [ $label, $description, $corners, $density, $font, $style, $headings ] ) {
			$presets[] = compact( 'name', 'label', 'description', 'corners', 'density', 'font', 'style', 'headings' );
		}
		$image = static fn( int $id ): ?string => $id ? ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: null ) : null;
		return array(
			'theme'         => $stored['theme'],
			'css'           => $stored['css'],
			'brand'         => $stored['brand'],
			'brandImages'   => array(
				'logo'     => $image( $stored['brand']['logo'] ),
				'logoDark' => $image( $stored['brand']['logoDark'] ),
			),
			'login'         => $stored['login'],
			'loginImage'    => $stored['login']['image'] ? ( wp_get_attachment_image_url( $stored['login']['image'], 'large' ) ?: null ) : null,
			'signInPreviewUrl' => add_query_arg( AppearanceAdmin::PREVIEW, '1', $this->settings->url( 'sign-in' ) ),
			'site'          => array(
				'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'icon' => get_site_icon_url( 96 ) ?: null,
			),
			'templates'     => $stored['templates'],
			'canEditCss'    => Appearance::can_edit_css(),
			'changedByCode' => wp_json_encode( Appearance::theme() ) !== wp_json_encode( $stored['theme'] ),
			'defaults'      => Appearance::defaults(),
			'presets'       => $presets,
			'previewUrl'    => add_query_arg( AppearanceAdmin::PREVIEW, '1', $this->settings->url( $this->preview_page() ) ),
		);
	}

	/**
	 * The page the Appearance preview opens: the edit page of the newest entry in the first
	 * collection of the app's menu, since its fields show the most of the look. The app's start page when there is none.
	 */
	private function preview_page(): string {
		$enabled = array_column( array_filter( $this->detector->collections(), static fn( array $collection ) => $collection['enabled'] ), 'name' );
		/**
		 * The entry the Appearance preview opens: a post ID, or 0 for the newest entry of the first collection.
		 * An entry of a collection that is off is not opened.
		 *
		 * @since 0.1.0
		 *
		 * @param int $post_id 0.
		 */
		$chosen = (int) apply_filters( 'wpcollections_appearance_preview_entry', 0 );
		if ( $chosen && in_array( get_post_type( $chosen ), $enabled, true ) ) {
			return 'content/' . get_post_type( $chosen ) . '/' . $chosen;
		}
		foreach ( $this->detector->collections() as $collection ) {
			if ( ! $collection['enabled'] ) {
				continue;
			}
			$newest = get_posts(
				array(
					'post_type'      => $collection['name'],
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => 1,
					'orderby'        => 'modified',
					'fields'         => 'ids',
				)
			);
			if ( $newest ) {
				return 'content/' . $collection['name'] . '/' . $newest[0];
			}
		}
		return '';
	}

	/** Expects theme (see Appearance::clean_theme), brand (logo, logoDark, name), login (the sign-in page) and, from people who may edit CSS, css. */
	public function save_appearance( WP_REST_Request $request ): array|WP_Error {
		$sent = array( 'theme' => (array) ( $request['theme'] ?? array() ) );
		foreach ( array( 'brand', 'login' ) as $key ) {
			if ( is_array( $request[ $key ] ) ) {
				$sent[ $key ] = $request[ $key ];
			}
		}
		if ( is_string( $request['css'] ) ) {
			$sent['css'] = $request['css'];
		}
		return self::told( $this->appearance->save( $sent ) );
	}

	/** Saves the theme and CSS sent as a template with this name, replacing one with the same name. */
	public function save_template( WP_REST_Request $request ): array|WP_Error {
		$result = Appearance::save_template( (string) $request['name'], (array) ( $request['theme'] ?? array() ), is_string( $request['css'] ) ? $request['css'] : '' );
		return self::told( is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Template saved.', 'collections-dashboard' ) ) );
	}

	public function delete_template( WP_REST_Request $request ): array|WP_Error {
		return Appearance::delete_template( (string) $request['id'] )
			? self::told( array( 'success', __( 'Template deleted.', 'collections-dashboard' ) ) )
			: new WP_Error( 'wpcollections_admin', __( 'There is no such template.', 'collections-dashboard' ), array( 'status' => 404 ) );
	}
}
