<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\StagedChanges;

final class PublishChanges {

	public function __construct(
		private Items $items,
		private EntryForm $form,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	public function publish( Item $item, bool $overwrite ): array {
		if ( ! $this->permissions->can( 'edit', $item->kind(), $item->id() ) ) {
			return self::failed( Permissions::forbidden() );
		}
		$change = $this->items->change( $item );
		if ( $change->is_empty() ) {
			return array( 'status' => 'unchanged' );
		}
		$refused = $this->refusal_by_current_rules( $item, $change ) ?? $this->stopped_by_a_plugin( $item, $change );
		if ( $refused ) {
			return self::failed( $refused );
		}
		$is_sent_for_review = $item->can_be_reviewed()
			&& ! $this->permissions->can( 'publish', $item->kind(), $item->id() )
			&& self::make_pending_for_review( $item, $change );
		$object_id          = $item->object_id();
		$fields             = self::changed_fields_by_id( $item, $change );

		$labels_changed_in_wordpress = $this->labels_changed_in_wordpress( $fields, $change, $object_id );
		if ( $labels_changed_in_wordpress && ! $overwrite ) {
			return array(
				'status'  => 'conflict',
				/* translators: %s: field names */
				'message' => sprintf( __( 'Changed in WordPress in the meantime: %s.', 'collections-dashboard' ), implode( ', ', $labels_changed_in_wordpress ) ),
			);
		}

		$error = $this->write( $item, $fields, $change );
		if ( $error ) {
			return self::failed( $error );
		}
		if ( FieldDetector::has_acf() ) {
			do_action( 'acf/save_post', $object_id ); // phpcs:ignore WordPress.NamingConventions -- ACF's own hook.
		}
		$status = $is_sent_for_review ? 'sent' : 'published';
		$this->staged_changes->clear( $item->kind(), $item->id() );
		$this->staged_changes->add_history( $item->kind(), $item->id(), $status, array_column( $fields, 'label' ) );
		do_action( 'wpcollections_published', $item->kind(), $object_id );
		return array( 'status' => $status );
	}

	private function refusal_by_current_rules( Item $item, Change $change ): ?\WP_Error {
		$editable  = array_column( $item->fields(), 'supported', 'id' );
		$form      = $this->form->fields( $item );
		$object_id = $item->object_id();
		$problems  = array();
		foreach ( $form as $field ) {
			if ( $change->has( $field['id'] ) && ! $field['supported'] && ! empty( $editable[ $field['id'] ] ) ) {
				/* translators: 1: field label, 2: why the field cannot be changed */
				$problems[ $field['id'] ] = sprintf( __( '%1$s can no longer be changed: %2$s', 'collections-dashboard' ), $field['label'], $field['notice'] );
			}
		}
		if ( ! $problems ) {
			$after_publishing = array();
			foreach ( $form as $field ) {
				$after_publishing[ $field['key'] ] = $change->value( $field['id'], fn() => $this->values->read( $field, $object_id ) );
			}
			$problems = (array) apply_filters( 'wpcollections_entry_problems', array(), $form, $after_publishing, $item->kind(), $object_id );
		}
		if ( ! $problems ) {
			return null;
		}
		return new \WP_Error(
			'wpcollections_invalid',
			implode( ' ', array_map( 'strval', $problems ) ),
			array(
				'status' => 422,
				'fields' => $problems,
			)
		);
	}

	private function stopped_by_a_plugin( Item $item, Change $change ): ?\WP_Error {
		$error = apply_filters( 'wpcollections_before_publish', null, $item->kind(), $item->object_id(), $change->values );
		return is_wp_error( $error ) ? $error : null;
	}

	private static function make_pending_for_review( Item $item, Change $change ): bool {
		$status = $change->value( 'core:post_status', static fn() => get_post_status( (int) $item->id() ) );
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) ) {
			$status                             = 'pending';
			$change->values['core:post_status'] = $status;
		}
		return 'pending' === $status;
	}

	private static function changed_fields_by_id( Item $item, Change $change ): array {
		$all    = array_column( $item->fields(), null, 'id' );
		$fields = array();
		foreach ( array_keys( $change->values ) as $field_id ) {
			if ( isset( $all[ $field_id ] ) ) {
				$fields[ $field_id ] = $all[ $field_id ];
			}
		}
		return $fields;
	}

	private function labels_changed_in_wordpress( array $fields, Change $change, int|string $object_id ): array {
		$labels = array();
		foreach ( $fields as $field_id => $field ) {
			if ( $change->is_overtaken_by( $field_id, $this->values->read( $field, $object_id ) ) ) {
				$labels[] = $field['label'];
			}
		}
		return $labels;
	}

	private function write( Item $item, array $fields, Change $change ): ?\WP_Error {
		$own_values = array();
		foreach ( $fields as $field_id => $field ) {
			$value = $change->values[ $field_id ];
			if ( WordPressSource::is_column( $field ) ) {
				$own_values[ $field['name'] ] = $value;
			} else {
				$this->values->write( $field, $item->object_id(), $value );
			}
		}
		return $item->update( WordPressSource::post_values( $own_values ) );
	}

	private static function failed( \WP_Error $error ): array {
		return array(
			'status'  => 'failed',
			'message' => $error->get_error_message(),
		);
	}
}
