<?php

namespace WordPressCollections\Entries;

use WordPressCollections\Permissions;
use WordPressCollections\StagedChanges;

/** Throws saved changes away. A new entry that never was on the website goes to the trash. */
final class DiscardChanges {

	public function __construct(
		private Items $items,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	public function discard( Item $item ): ?\WP_Error {
		if ( ! $this->permissions->can( 'edit', $item->kind(), $item->id() ) ) {
			return Permissions::forbidden();
		}
		$is_new = 'new' === $item->state( $this->items->change( $item ) );
		$this->staged_changes->clear( $item->kind(), $item->id() );
		if ( $is_new ) {
			wp_trash_post( $item->object_id() );
		} else {
			$this->staged_changes->add_history( $item->kind(), $item->id(), 'discarded', array() );
		}
		return null;
	}
}
