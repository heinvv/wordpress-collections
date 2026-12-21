<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

/** Opens an entry or options page in the form, with waiting changes filled in. */
final class OpenEntry {

	public function __construct(
		private Items $items,
		private EntryForm $form,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	public function open( Item $item ): array {
		$fields = $this->form->fields( $item );
		$change = $this->items->change( $item );
		$values = array();
		foreach ( $fields as $field ) {
			$live                   = fn() => $field['supported'] ? $this->values->read( $field, $item->object_id() ) : null;
			$values[ $field['id'] ] = $this->values->for_form( $field, $change->value( $field['id'], $live ) );
		}
		$can = $this->permissions->all( $item->kind(), $item->id() );
		return $item->summary( $change ) + array(
			'can'        => $can,
			'readOnly'   => $can['edit'] ? null : $this->permissions->who_can_edit( $item->kind(), $item->id() ),
			'kind'       => $item->kind(),
			'fields'     => $fields,
			'values'     => (object) $values,
			'changed'    => array_keys( $change->values ),
			'references' => $this->values->references( $fields, $values ),
			'history'    => $this->staged_changes->history( $item->kind(), $item->id() ),
		);
	}
}
