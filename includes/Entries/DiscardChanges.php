<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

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
		do_action( 'wpcollections_discarded', $item->kind(), $item->object_id(), $is_new );
		return null;
	}
}
