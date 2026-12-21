<?php

namespace WordPressCollections\Entries;

use WordPressCollections\FieldDetector;
use WordPressCollections\Permissions;
use WordPressCollections\StagedChanges;

/** Finds entries and options pages, and the changes that wait for them. */
final class Items {

	public function __construct(
		private FieldDetector $detector,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	public function get( string $kind, string $id ): Item {
		return 'single' === $kind ? new OptionsPageItem( $this->detector, $id ) : new PostItem( $this->detector, (int) $id );
	}

	/** Whether the item exists here and the current person may at least look at it. */
	public function is_available( Item $item ): bool {
		return $item->exists() && $this->permissions->can( 'read', $item->kind(), $item->id() );
	}

	public function change( Item $item ): Change {
		return Change::from( $this->staged_changes->get( $item->kind(), $item->id() ) );
	}

	/**
	 * Items with changes that the current person may publish or discard. Other people's
	 * changes they cannot touch stay out of their list.
	 *
	 * @return Item[]
	 */
	public function waiting(): array {
		$items = array_map(
			fn( array $item ) => $this->get( $item['kind'], $item['id'] ),
			$this->staged_changes->all( $this->post_types() )
		);
		return array_values( array_filter( $items, fn( Item $item ) => $this->is_available( $item ) && $this->permissions->can( 'edit', $item->kind(), $item->id() ) ) );
	}

	/** @return string[] The post types that have a collection. */
	public function post_types(): array {
		return array_column( $this->detector->collections(), 'name' );
	}
}
