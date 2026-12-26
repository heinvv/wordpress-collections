<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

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
		/**
		 * Fires after waiting changes were thrown away.
		 *
		 * @since 0.1.0
		 *
		 * @param string     $kind      entry or single.
		 * @param int|string $object_id The post id, or the options page's post id.
		 * @param bool       $was_new   Whether it was a new entry that never went live; it is now in the trash.
		 */
		do_action( 'wpcollections_discarded', $item->kind(), $item->object_id(), $is_new );
		return null;
	}
}
