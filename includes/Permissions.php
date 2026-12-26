<?php

namespace CollectionsDashboard;

/**
 * What the current person may do with an entry, following WordPress's own rules:
 * an editor changes every entry, an author their own, a contributor their own drafts.
 *
 * Data managers and administrators may change every entry, as they could before.
 */
final class Permissions {

	public const ACTIONS = array( 'read', 'edit', 'publish', 'remove' );

	public function __construct( private FieldDetector $detector ) {}

	public static function has_full_access(): bool {
		return current_user_can( Role::ADMINISTER ) || in_array( Role::NAME, (array) wp_get_current_user()->roles, true );
	}

	/**
	 * Whether the current person may read, edit, publish or remove an entry or a single.
	 *
	 * "publish" means the change may go live as it is; without it, a contributor's
	 * new entry is sent for review instead.
	 */
	public function can( string $action, string $kind, string $id ): bool {
		$allowed = $this->own_answer( $action, $kind, $id );
		/**
		 * Lets a plugin allow or refuse an action on one entry.
		 *
		 * @since 0.1.0
		 *
		 * @param bool   $allowed Whether the person may do it.
		 * @param string $action  read, edit, publish or remove.
		 * @param string $kind    entry or single.
		 * @param string $id      The post id, or the options page's slug.
		 */
		return (bool) apply_filters( 'wpcollections_can', $allowed, $action, $kind, $id );
	}

	private function own_answer( string $action, string $kind, string $id ): bool {
		if ( self::has_full_access() ) {
			return true;
		}
		if ( 'single' === $kind ) {
			$single = $this->detector->single( $id );
			return $single && 'remove' !== $action && current_user_can( $single['capability'] ?? 'edit_posts' );
		}
		$post = get_post( (int) $id );
		if ( ! $post ) {
			return false;
		}
		$type = get_post_type_object( $post->post_type );
		return match ( $action ) {
			'read' => current_user_can( 'read_post', $post->ID ),
			'edit' => current_user_can( 'edit_post', $post->ID ),
			'publish' => current_user_can( 'edit_post', $post->ID ) && $type && current_user_can( $type->cap->publish_posts ),
			'remove' => current_user_can( 'delete_post', $post->ID ),
			default => false,
		};
	}

	/** @return array<string, bool> What the person may do, by action. */
	public function all( string $kind, string $id ): array {
		$answers = array();
		foreach ( self::ACTIONS as $action ) {
			$answers[ $action ] = $this->can( $action, $kind, $id );
		}
		return $answers;
	}

	public function can_create( string $post_type ): bool {
		$type = get_post_type_object( $post_type );
		return self::has_full_access() || ( $type && current_user_can( $type->cap->create_posts ) );
	}

	/** Whether new entries of this type go live when this person publishes them, or wait for review. */
	public function can_publish_in( string $post_type ): bool {
		$type = get_post_type_object( $post_type );
		return self::has_full_access() || ( $type && current_user_can( $type->cap->publish_posts ) );
	}

	public function can_upload(): bool {
		return self::has_full_access() || current_user_can( 'upload_files' );
	}

	public function can_edit_media( int $attachment_id ): bool {
		return self::has_full_access() || current_user_can( 'edit_post', $attachment_id );
	}

	public function can_remove_media( int $attachment_id ): bool {
		return self::has_full_access() || current_user_can( 'delete_post', $attachment_id );
	}

	/**
	 * Whether the list should leave out other people's drafts, the way wp-admin hides
	 * what someone cannot open. Returns the statuses that stay visible for everyone.
	 *
	 * @return string[]|null Null when the person may see every entry.
	 */
	public function statuses_of_others( string $post_type ): ?array {
		$type = get_post_type_object( $post_type );
		if ( self::has_full_access() || ! $type || current_user_can( $type->cap->edit_others_posts ) ) {
			return null;
		}
		return current_user_can( $type->cap->read_private_posts ) ? array( 'publish', 'private' ) : array( 'publish' );
	}

	/** One line for someone who may look at an entry but not change it. */
	public function who_can_edit( string $kind, string $id ): string {
		if ( 'single' === $kind ) {
			return __( 'You can view this page. An editor can change it.', 'collections-dashboard' );
		}
		$post   = get_post( (int) $id );
		$author = $post ? get_userdata( (int) $post->post_author ) : false;
		if ( $author && get_current_user_id() === (int) $post->post_author ) {
			return __( 'This entry is on the website or waiting for review. An editor can change it now.', 'collections-dashboard' );
		}
		if ( $author ) {
			/* translators: %s: name of the person who wrote the entry */
			return sprintf( __( 'You can view this entry. %s and editors can change it.', 'collections-dashboard' ), $author->display_name );
		}
		return __( 'You can view this entry. An editor can change it.', 'collections-dashboard' );
	}

	public static function forbidden(): \WP_Error {
		return new \WP_Error( 'wpcollections_forbidden', __( 'You cannot change this. Ask an editor.', 'collections-dashboard' ), array( 'status' => 403 ) );
	}
}
