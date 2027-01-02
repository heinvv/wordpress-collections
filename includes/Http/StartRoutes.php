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

final class StartRoutes extends Routes {

	public const SAW_THE_WORDPRESS_CLOSED_NOTE_META = 'wpcollections_saw_wordpress_closed_note';

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private Entries $entries,
		private Permissions $permissions
	) {}

	public function register(): void {
		$this->route( 'GET', '/start', array( $this, 'start' ) );
		$this->route( 'POST', '/start/wordpress-closed-note', array( $this, 'saw_the_wordpress_closed_note' ) );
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
				'role'  => self::role_display_name( $user ),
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
			'menu'           => array_values( (array) apply_filters( 'wpcollections_menu', $this->settings->menu_groups(), array_column( $this->detector->collections(), 'name' ) ) ),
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
			'wordpressClosedNote' => Role::is_locked_out_of_wordpress( $user ) && ! get_user_meta( $user->ID, self::SAW_THE_WORDPRESS_CLOSED_NOTE_META, true ),
		);
	}

	public function saw_the_wordpress_closed_note(): array {
		update_user_meta( get_current_user_id(), self::SAW_THE_WORDPRESS_CLOSED_NOTE_META, '1' );
		return array( 'ok' => true );
	}

	private static function role_display_name( \WP_User $user ): string {
		if ( current_user_can( Role::ADMINISTER ) ) {
			return translate_user_role( 'Administrator' );
		}
		$names = wp_roles()->get_names();
		$role  = $user->roles[0] ?? '';
		return isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : '';
	}
}
