<?php

namespace WordPressCollections;

/**
 * Which WordPress roles may use the app, what each role may do with content,
 * and roles an administrator adds here.
 *
 * Only content capabilities are offered, so a role made here can never manage
 * plugins, themes, users or settings, nor place scripts (unfiltered_html).
 * The administrator role is never changed.
 */
final class Roles {

	private const CUSTOM_OPTION = 'wpcollections_custom_roles';

	/**
	 * @return array<string, array<string, string>> Capabilities offered per group, with what they mean.
	 */
	public static function capability_groups(): array {
		return array(
			__( 'Posts and other collections', 'wordpress-collections' ) => array(
				'edit_posts'             => __( 'Write their own entries', 'wordpress-collections' ),
				'publish_posts'          => __( 'Publish them', 'wordpress-collections' ),
				'edit_published_posts'   => __( 'Change their own entries after publishing', 'wordpress-collections' ),
				'delete_posts'           => __( 'Remove their own drafts', 'wordpress-collections' ),
				'delete_published_posts' => __( 'Remove their own published entries', 'wordpress-collections' ),
				'edit_others_posts'      => __( 'Change everyone\'s entries', 'wordpress-collections' ),
				'delete_others_posts'    => __( 'Remove everyone\'s entries', 'wordpress-collections' ),
				'read_private_posts'     => __( 'See private entries', 'wordpress-collections' ),
				'edit_private_posts'     => __( 'Change private entries', 'wordpress-collections' ),
				'delete_private_posts'   => __( 'Remove private entries', 'wordpress-collections' ),
			),
			__( 'Pages', 'wordpress-collections' ) => array(
				'edit_pages'             => __( 'Write their own pages', 'wordpress-collections' ),
				'publish_pages'          => __( 'Publish them', 'wordpress-collections' ),
				'edit_published_pages'   => __( 'Change their own pages after publishing', 'wordpress-collections' ),
				'delete_pages'           => __( 'Remove their own drafts', 'wordpress-collections' ),
				'delete_published_pages' => __( 'Remove their own published pages', 'wordpress-collections' ),
				'edit_others_pages'      => __( 'Change everyone\'s pages', 'wordpress-collections' ),
				'delete_others_pages'    => __( 'Remove everyone\'s pages', 'wordpress-collections' ),
				'read_private_pages'     => __( 'See private pages', 'wordpress-collections' ),
				'edit_private_pages'     => __( 'Change private pages', 'wordpress-collections' ),
				'delete_private_pages'   => __( 'Remove private pages', 'wordpress-collections' ),
			),
			__( 'Other', 'wordpress-collections' ) => array(
				'upload_files'      => __( 'Upload files', 'wordpress-collections' ),
				'manage_categories' => __( 'Manage categories and tags', 'wordpress-collections' ),
			),
		);
	}

	/** @return string[] */
	public static function offered_capabilities(): array {
		return array_merge( ...array_map( 'array_keys', array_values( self::capability_groups() ) ) );
	}

	/**
	 * Roles shown on the Permissions page: all but the administrator's.
	 *
	 * @return array<string, array{name: string, label: string, access: bool, dashboard: string, people: int, custom: bool, fixed: bool}>
	 */
	public function all(): array {
		$counts = count_users()['avail_roles'] ?? array();
		$custom = $this->custom();
		$roles  = array();
		foreach ( wp_roles()->roles as $name => $role ) {
			if ( 'administrator' === $name ) {
				continue;
			}
			$roles[ $name ] = array(
				'name'   => $name,
				'label'  => translate_user_role( $role['name'] ),
				'access'    => ! empty( $role['capabilities'][ Role::ACCESS ] ),
				'dashboard' => Role::dashboard_of_role( $name ),
				'people' => (int) ( $counts[ $name ] ?? 0 ),
				'custom' => in_array( $name, $custom, true ),
				'fixed'  => Role::NAME === $name,
			);
		}
		return $roles;
	}

	/** @return string[] Roles added on the Permissions page. */
	public function custom(): array {
		return array_values( array_filter( (array) get_option( self::CUSTOM_OPTION, array() ), static fn( $name ) => is_string( $name ) && get_role( $name ) ) );
	}

	private static function editable( string $name ): ?\WP_Role {
		return 'administrator' === $name || Role::NAME === $name ? null : get_role( $name );
	}

	/**
	 * Gives the listed roles access to the app and takes it from the others, and keeps
	 * the WordPress dashboard open for the roles listed in $open_dashboards.
	 *
	 * @param string[] $names
	 * @param string[] $open_dashboards
	 */
	public function set_access( array $names, array $open_dashboards = array() ): true {
		Role::set_role_dashboards( array_intersect( $open_dashboards, array_keys( $this->all() ) ) );
		foreach ( array_keys( $this->all() ) as $name ) {
			$role = self::editable( $name );
			if ( ! $role ) {
				continue;
			}
			if ( in_array( $name, $names, true ) ) {
				$role->add_cap( Role::ACCESS );
			} else {
				$role->remove_cap( Role::ACCESS );
			}
		}
		return true;
	}

	/**
	 * Sets what a role may do with content. Capabilities that are not offered here stay as they are.
	 *
	 * @param string[] $granted
	 */
	public function set_capabilities( string $name, array $granted ): true|\WP_Error {
		$role = self::editable( $name );
		if ( ! $role ) {
			return new \WP_Error( 'wpcollections_role', __( 'This role cannot be changed here.', 'wordpress-collections' ) );
		}
		foreach ( self::offered_capabilities() as $capability ) {
			if ( in_array( $capability, $granted, true ) ) {
				$role->add_cap( $capability );
			} else {
				$role->remove_cap( $capability );
			}
		}
		return true;
	}

	/** Adds a role that starts with the content capabilities of another one, and access to the app. */
	public function create( string $label, string $based_on ): string|\WP_Error {
		$label = sanitize_text_field( $label );
		$slug  = str_replace( '-', '_', sanitize_title( $label ) );
		if ( '' === $label || '' === $slug ) {
			return new \WP_Error( 'wpcollections_role', __( 'Give the role a name.', 'wordpress-collections' ) );
		}
		if ( get_role( $slug ) || in_array( strtolower( $label ), array_map( 'strtolower', wp_roles()->get_names() ), true ) ) {
			return new \WP_Error( 'wpcollections_role', __( 'A role with this name already exists.', 'wordpress-collections' ) );
		}
		$base         = 'administrator' === $based_on ? null : get_role( $based_on );
		$capabilities = array(
			'read'       => true,
			Role::ACCESS => true,
		);
		foreach ( self::offered_capabilities() as $capability ) {
			if ( $base && $base->has_cap( $capability ) ) {
				$capabilities[ $capability ] = true;
			}
		}
		add_role( $slug, $label, $capabilities );
		update_option( self::CUSTOM_OPTION, array_values( array_unique( array_merge( $this->custom(), array( $slug ) ) ) ), false );
		return $slug;
	}

	/** Removes a role added here, once nobody has it any more. */
	public function delete( string $name ): true|\WP_Error {
		if ( ! in_array( $name, $this->custom(), true ) ) {
			return new \WP_Error( 'wpcollections_role', __( 'Only roles added here can be removed here.', 'wordpress-collections' ) );
		}
		if ( ( count_users()['avail_roles'][ $name ] ?? 0 ) > 0 ) {
			return new \WP_Error( 'wpcollections_role', __( 'Some people still have this role. Give them another role first.', 'wordpress-collections' ) );
		}
		remove_role( $name );
		update_option( self::CUSTOM_OPTION, array_values( array_diff( $this->custom(), array( $name ) ) ), false );
		return true;
	}
}
