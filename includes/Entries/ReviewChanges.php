<?php

namespace WordPressCollections\Entries;

use WordPressCollections\FieldValues;
use WordPressCollections\Role;

/** Lists every saved change that is waiting, with the old and the new value. */
final class ReviewChanges {

	public function __construct( private Items $items, private FieldValues $values ) {}

	public function count(): int {
		return count( $this->items->waiting() );
	}

	public function list(): array {
		return array_map( array( $this, 'describe' ), $this->items->waiting() );
	}

	private function describe( Item $item ): array {
		$change = $this->items->change( $item );
		$fields = array_column( $item->fields(), null, 'id' );
		$old    = array();
		$shown  = array();
		foreach ( array_keys( $change->values ) as $field_id ) {
			$field = $fields[ $field_id ] ?? null;
			if ( $field && ( $field['inForm'] || current_user_can( Role::ADMINISTER ) ) ) {
				$shown[]          = $field;
				$old[ $field_id ] = $this->values->read( $field, $item->object_id() );
			}
		}
		return array(
			'kind'       => $item->kind(),
			'id'         => $item->id(),
			'collection' => $item->collection(),
			'title'      => $item->summary( $change )['title'],
			'state'      => $item->state( $change ),
			'person'     => get_userdata( $change->user )->display_name ?? __( 'Someone', 'wordpress-collections' ),
			'time'       => gmdate( 'c', $change->time ),
			'fields'     => $shown,
			'before'     => (object) $old,
			'after'      => (object) array_intersect_key( $change->values, $old ),
			'references' => $this->references( $shown, $change->values, $old ),
		);
	}

	/** The files, entries, terms and people that the new and the old values point at. */
	private function references( array $fields, array $new, array $old ): array {
		$old_references = $this->values->references( $fields, $old );
		$references     = $this->values->references( $fields, $new );
		foreach ( $references as $kind => $found ) {
			$references[ $kind ] = (object) ( (array) $found + (array) $old_references[ $kind ] );
		}
		return $references;
	}
}
