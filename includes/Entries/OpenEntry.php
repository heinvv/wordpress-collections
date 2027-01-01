<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

final class OpenEntry {

	public function __construct(
		private Items $items,
		private EntryForm $form,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	public function open( Item $item ): array {
		$fields                           = $this->form->fields( $item );
		$change                           = $this->items->change( $item );
		$values                           = array();
		$website_values_of_waiting_fields = array();
		$is_new                           = 'new' === $item->state( $change );
		foreach ( $fields as $field ) {
			$live                   = fn() => $field['supported'] ? $this->values->read( $field, $item->object_id() ) : null;
			$values[ $field['id'] ] = $this->values->for_form( $field, $change->value( $field['id'], $live ) );
			if ( ! $is_new && $field['supported'] && $change->has( $field['id'] ) ) {
				$website_values_of_waiting_fields[ $field['id'] ] = $this->values->for_form( $field, $live() );
			}
		}
		$can = $this->permissions->all( $item->kind(), $item->id() );
		return $item->summary( $change ) + array(
			'can'        => $can,
			'readOnly'   => $can['edit'] ? null : $this->permissions->who_can_edit( $item->kind(), $item->id() ),
			'kind'       => $item->kind(),
			'fields'     => $fields,
			'values'     => (object) $values,
			'website'    => (object) $website_values_of_waiting_fields,
			'changed'    => array_keys( $change->values ),
			'references' => $this->values->references_of_both( $fields, $values, $website_values_of_waiting_fields ),
			'history'    => $this->staged_changes->history( $item->kind(), $item->id() ),
			'preview'    => $can['edit'] ? self::preview_url( $item ) : null,
		);
	}

	private static function preview_url( Item $item ): ?string {
		$post = 'entry' === $item->kind() ? get_post( (int) $item->object_id() ) : null;
		return $post && is_post_type_viewable( $post->post_type ) ? PreviewChanges::url( $post ) : null;
	}
}
