<?php

namespace CollectionsDashboard\Http;

use CollectionsDashboard\AdminMenu;
use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;

/** What the app needs to know when it opens: the site, the person and the collections. */
final class StartRoutes extends Routes {

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private Entries $entries,
		private Permissions $permissions
	) {}

	public function register(): void {
		$this->route( 'GET', '/start', array( $this, 'start' ) );
	}

	public function start(): array {
		$user  = wp_get_current_user();
		$brand = Appearance::brand();
		return array(
			'siteName'       => $brand['name'],
			'siteUrl'        => home_url( '/' ),
			'icon'           => $brand['icon'],
			'iconDark'       => $brand['iconDark'],
			'address'        => preg_replace( '#^https?://#', '', $this->settings->url() ),
			'person'         => array(
				'name'  => $user->display_name,
				'email' => $user->user_email,
				'role'  => self::role_name( $user ),
			),
			'canAdminister'  => current_user_can( Role::ADMINISTER ),
			'permissionsUrl' => AdminMenu::permissions_url(),
			'setupUrl'       => SetupAdmin::url(),
			'appearanceUrl'  => AppearanceAdmin::url(),
			'hasAcf'         => FieldDetector::has_acf(),
			'collections'    => array_map(
				fn( array $collection ) => $collection + array(
					'canCreate'  => $this->permissions->can_create( $collection['name'] ),
					'canPublish' => $this->permissions->can_publish_in( $collection['name'] ),
				),
				$this->detector->collections()
			),
			'singles'        => array_values(
				array_map(
					static fn( array $single ) => array_diff_key( $single, array( 'postId' => 1, 'capability' => 1 ) ),
					array_filter( $this->detector->singles(), fn( array $single ) => $this->permissions->can( 'read', 'single', $single['name'] ) )
				)
			),
			'mediaCount'     => array_sum( array_map( 'intval', array_diff_key( (array) wp_count_attachments(), array( 'trash' => 1 ) ) ) ),
			'waiting'        => $this->entries->waiting_count(),
			'uploadLimit'    => wp_max_upload_size(),
			'canUpload'      => $this->permissions->can_upload(),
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
}
