<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Entries\DiscardChanges;
use CollectionsDashboard\Entries\EntryForm;
use CollectionsDashboard\Entries\EntryQuery;
use CollectionsDashboard\Entries\Items;
use CollectionsDashboard\Entries\ListEntries;
use CollectionsDashboard\Entries\OpenEntry;
use CollectionsDashboard\Entries\PublishChanges;
use CollectionsDashboard\Entries\ReviewChanges;
use CollectionsDashboard\Entries\SaveEntry;
use CollectionsDashboard\Entries\TrashEntry;

/**
 * Lists, opens, saves and publishes entries ("entry": a post) and options pages ("single").
 *
 * The one door for the REST routes and the abilities. Each task has its own class in Entries/.
 */
final class Entries {

	public const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	private Items $items;
	private ListEntries $list_entries;
	private OpenEntry $open_entry;
	private SaveEntry $save_entry;
	private ReviewChanges $review_changes;
	private PublishChanges $publish_changes;
	private DiscardChanges $discard_changes;
	private TrashEntry $trash_entry;

	public function __construct( FieldDetector $detector, FieldValues $values, StagedChanges $staged_changes, Permissions $permissions ) {
		$form                  = new EntryForm( $values );
		$this->items           = new Items( $detector, $staged_changes, $permissions );
		$this->list_entries    = new ListEntries( $this->items, new EntryQuery( $permissions ), $detector, $values );
		$this->open_entry      = new OpenEntry( $this->items, $form, $values, $staged_changes, $permissions );
		$this->save_entry      = new SaveEntry( $this->items, $form, $detector, $values, $staged_changes, $permissions );
		$this->review_changes  = new ReviewChanges( $this->items, $values );
		$this->publish_changes = new PublishChanges( $this->items, $form, $values, $staged_changes, $permissions );
		$this->discard_changes = new DiscardChanges( $this->items, $staged_changes, $permissions );
		$this->trash_entry     = new TrashEntry( $staged_changes, $permissions );
	}

	/** @return string[] */
	public function enabled_post_types(): array {
		return $this->items->post_types();
	}

	/** Whether the entry exists here and the current person may at least look at it. */
	public function is_available( string $kind, string $id ): bool {
		return $this->items->is_available( $this->items->get( $kind, $id ) );
	}

	/** The first image field a collection has. */
	public function image_field( array $fields ): ?array {
		return ListEntries::image_field( $fields );
	}

	public function list( string $post_type, array $request ): array {
		return $this->list_entries->list( $post_type, $request );
	}

	public function detail( string $kind, string $id ): array {
		return $this->open_entry->open( $this->items->get( $kind, $id ) );
	}

	/** @return array|\WP_Error The new entry as detail() gives it. */
	public function create( string $post_type, array $values ): array|\WP_Error {
		$item = $this->save_entry->create( $post_type, $values );
		return is_wp_error( $item ) ? $item : $this->open_entry->open( $item );
	}

	/** @return array|\WP_Error The entry as detail() gives it. */
	public function save( string $kind, string $id, array $values ): array|\WP_Error {
		$item = $this->items->get( $kind, $id );
		return $this->save_entry->save( $item, $values ) ?? $this->open_entry->open( $item );
	}

	public function review(): array {
		return $this->review_changes->list();
	}

	public function waiting_count(): int {
		return $this->review_changes->count();
	}

	/** @return array{status: string, message?: string} */
	public function publish( string $kind, string $id, bool $overwrite ): array {
		return $this->publish_changes->publish( $this->items->get( $kind, $id ), $overwrite );
	}

	public function discard( string $kind, string $id ): bool|\WP_Error {
		return $this->discard_changes->discard( $this->items->get( $kind, $id ) ) ?? true;
	}

	public function trash( int $post_id ): bool|\WP_Error {
		return $this->trash_entry->trash( $post_id ) ?? true;
	}
}
