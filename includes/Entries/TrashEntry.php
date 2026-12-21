<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

/** Moves an entry to WordPress's trash, along with its saved changes. */
final class TrashEntry {

	public function __construct( private StagedChanges $staged_changes, private Permissions $permissions ) {}

	public function trash( int $post_id ): ?\WP_Error {
		if ( ! $this->permissions->can( 'remove', 'entry', (string) $post_id ) ) {
			return Permissions::forbidden();
		}
		$this->staged_changes->clear( 'entry', (string) $post_id );
		wp_trash_post( $post_id );
		return null;
	}
}
