<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\StagedChanges;

/**
 * Puts saved changes on the website. Someone who may not publish, such as a contributor,
 * sends a new entry for review instead: it becomes Pending, as in WordPress.
 */
final class PublishChanges {

	public function __construct(
		private Items $items,
		private EntryForm $form,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	/**
	 * @param bool $overwrite Whether to replace what someone changed in WordPress in the meantime.
	 * @return array{status: string, message?: string} published, sent, unchanged, conflict or failed.
	 */
	public function publish( Item $item, bool $overwrite ): array {
		if ( ! $this->permissions->can( 'edit', $item->kind(), $item->id() ) ) {
			return self::failed( Permissions::forbidden() );
		}
		$change = $this->items->change( $item );
		if ( $change->is_empty() ) {
			return array( 'status' => 'unchanged' );
		}
		$refused = $this->refusal( $item, $change ) ?? $this->stopped( $item, $change );
		if ( $refused ) {
			return self::failed( $refused );
		}
		$is_sent_for_review = $item->can_be_reviewed()
			&& ! $this->permissions->can( 'publish', $item->kind(), $item->id() )
			&& self::send_for_review( $item, $change );
		$object_id          = $item->object_id();
		$fields             = self::changed_fields( $item, $change );

		$overwritten = $this->overwritten( $fields, $change, $object_id );
		if ( $overwritten && ! $overwrite ) {
			return array(
				'status'  => 'conflict',
				/* translators: %s: field names */
				'message' => sprintf( __( 'Changed in WordPress in the meantime: %s.', 'collections-dashboard' ), implode( ', ', $overwritten ) ),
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
		/**
		 * Fires after a change went live, or was sent for review. Lets a site clear its cache or rebuild.
		 *
		 * @since 0.1.0
		 *
		 * @param string     $kind      entry or single.
		 * @param int|string $object_id The post id, or the options page's post id such as "options".
		 */
		do_action( 'wpcollections_published', $item->kind(), $object_id );
		return array( 'status' => $status );
	}

	/**
	 * A change waits between saving and publishing, and the entry can change meanwhile.
	 * Ask again what saving asked: whether each changed field may still be changed
	 * (`wpcollections_read_only_reason`), and whether the fields still fit together
	 * (`wpcollections_entry_problems`).
	 */
	private function refusal( Item $item, Change $change ): ?\WP_Error {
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
			/** This filter is documented in includes/Entries/SaveEntry.php. */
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

	/** Lets a plugin stop a publish, for example until someone approved it. */
	private function stopped( Item $item, Change $change ): ?\WP_Error {
		/**
		 * Lets a plugin stop a change from going live. Return a WP_Error to stop it: its message
		 * is shown to the person, and the change keeps waiting.
		 *
		 * @since 0.1.0
		 *
		 * @param \WP_Error|null       $error     Null to let it go live.
		 * @param string               $kind      entry or single.
		 * @param int|string           $object_id The post id, or the options page's post id.
		 * @param array<string, mixed> $values    The new values by field id.
		 */
		$error = apply_filters( 'wpcollections_before_publish', null, $item->kind(), $item->object_id(), $change->values );
		return is_wp_error( $error ) ? $error : null;
	}

	/** Turns "live" into "pending". Returns whether the entry will be waiting for review. */
	private static function send_for_review( Item $item, Change $change ): bool {
		$status = $change->value( 'core:post_status', static fn() => get_post_status( (int) $item->id() ) );
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) ) {
			$status                             = 'pending';
			$change->values['core:post_status'] = $status;
		}
		return 'pending' === $status;
	}

	/** @return array<string, array> The fields to publish by id, in the order in which they were changed. */
	private static function changed_fields( Item $item, Change $change ): array {
		$all    = array_column( $item->fields(), null, 'id' );
		$fields = array();
		foreach ( array_keys( $change->values ) as $field_id ) {
			if ( isset( $all[ $field_id ] ) ) {
				$fields[ $field_id ] = $all[ $field_id ];
			}
		}
		return $fields;
	}

	/** @return string[] The labels of the fields that someone changed in WordPress in the meantime. */
	private function overwritten( array $fields, Change $change, int|string $object_id ): array {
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
