<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\StagedChanges;

/** Keeps changes apart from the website. Only values that differ from the website are kept. */
final class SaveEntry {

	public function __construct(
		private Items $items,
		private EntryForm $form,
		private FieldDetector $detector,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	/** Makes a draft with these values. Returns its item, or what is wrong with the values. */
	public function create( string $post_type, array $values ): Item|\WP_Error {
		if ( ! $this->permissions->can_create( $post_type ) ) {
			return Permissions::forbidden();
		}
		$title   = sanitize_text_field( is_scalar( $values['core:post_title'] ?? null ) ? (string) $values['core:post_title'] : '' );
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $post_type,
					'post_status'  => 'draft',
					'post_title'   => '' === $title ? __( 'Untitled', 'collections-dashboard' ) : $title,
					'post_content' => '',
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		$item  = $this->items->get( 'entry', (string) $post_id );
		$error = $this->save( $item, array( 'core:post_status' => 'publish' ) + $values, true );
		if ( $error ) {
			wp_delete_post( $post_id, true );
		}
		return $error ?? $item;
	}

	/**
	 * @param array<string, mixed> $values New values by field id. Fields that are left out keep their value.
	 * @return \WP_Error|null What is wrong, or null when it was saved.
	 */
	public function save( Item $item, array $values, bool $is_new = false ): ?\WP_Error {
		if ( ! $this->permissions->can( 'edit', $item->kind(), $item->id() ) ) {
			return Permissions::forbidden();
		}
		$change       = $this->items->change( $item );
		$is_first     = $change->is_empty();
		$is_new       = $is_new || 'new' === $item->state( $change );
		$fields       = $this->fields( $item, $is_new );
		$labels       = array();
		$after_saving = array();
		$problems     = array();

		foreach ( $fields as $field ) {
			$field_id = $field['id'];
			$live     = $this->values->read( $field, $item->object_id() );
			if ( $field['supported'] && array_key_exists( $field_id, $values ) ) {
				$clean    = $this->values->clean( $field, $values[ $field_id ], $live );
				$rejected = $this->values->rejection( $field, $values[ $field_id ], $clean );
				if ( $rejected ) {
					$problems[ $field_id ] = $rejected;
				} else {
					if ( ! FieldValues::is_same( $change->value( $field_id, static fn() => $live ), $clean ) ) {
						$labels[ $field_id ] = $field['label'];
					}
					if ( FieldValues::is_same( $live, $clean ) && ! ( $is_new && 'core:post_title' === $field_id ) ) {
						$change->drop( $field_id );
					} else {
						$change->put( $field_id, $clean, $live );
					}
				}
			}
			$after_saving[ $field['key'] ] = $change->value( $field_id, static fn() => $live );
		}

		$problems += $this->problems( $fields, $change, $after_saving, $is_new, $problems );
		/**
		 * Lets a plugin add checks that look at several fields at once.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, string> $problems     Messages by field id.
		 * @param array<int, array>     $fields       The fields of the entry.
		 * @param array<string, mixed>  $after_saving The values by field key, as they would be after saving.
		 */
		$problems = (array) apply_filters( 'wpcollections_entry_problems', $problems, $fields, $after_saving, $item->kind(), $item->object_id() );
		if ( $problems ) {
			return new \WP_Error(
				'wpcollections_invalid',
				__( 'Some fields need your attention.', 'collections-dashboard' ),
				array(
					'status' => 422,
					'fields' => $problems,
				)
			);
		}

		$this->keep( $item, $change );
		$is_created = $is_new && $is_first;
		if ( $labels || $is_created ) {
			$this->staged_changes->add_history( $item->kind(), $item->id(), $is_created ? 'created' : 'saved', $is_new ? array() : $labels );
		}
		/**
		 * Fires after a change was saved. It waits: nothing is on the website yet.
		 *
		 * @since 0.1.0
		 *
		 * @param string               $kind      entry or single.
		 * @param int|string           $object_id The post id, or the options page's post id.
		 * @param array<string, mixed> $values    Every value that now waits, by field id.
		 */
		do_action( 'wpcollections_saved', $item->kind(), $item->object_id(), $change->values );
		return null;
	}

	/** The fields of the form. A new entry always has its status too, because saving it sets that. */
	private function fields( Item $item, bool $is_new ): array {
		$fields = $this->form->fields( $item );
		if ( $is_new && ! in_array( 'core:post_status', array_column( $fields, 'id' ), true ) ) {
			$fields[] = array_column( $this->detector->fields( $item->collection() ), null, 'id' )['core:post_status'];
		}
		return $fields;
	}

	/**
	 * Checks the fields that are shown and changed, or shown because of a change.
	 *
	 * @param array<string, string> $known Fields that already have a problem.
	 * @return array<string, string> Messages by field id.
	 */
	private function problems( array $fields, Change $change, array $after_saving, bool $is_new, array $known ): array {
		$problems = array();
		$context  = Conditions::with_group_values( $fields, $after_saving );
		foreach ( $fields as $field ) {
			if ( isset( $known[ $field['id'] ] ) || ! $field['supported'] ) {
				continue;
			}
			$must_check = $is_new || $change->has( $field['id'] ) || Conditions::depend_on( $field, array_keys( $change->values ), $fields );
			if ( ! $must_check || ! Conditions::are_met( $field['conditions'], $context ) ) {
				continue;
			}
			$problem = $this->values->problem( $field, $after_saving[ $field['key'] ], $context );
			if ( $problem ) {
				$problems[ $field['id'] ] = $problem;
			}
		}
		return $problems;
	}

	private function keep( Item $item, Change $change ): void {
		if ( $change->is_empty() ) {
			$this->staged_changes->clear( $item->kind(), $item->id() );
		} else {
			$this->staged_changes->set( $item->kind(), $item->id(), $change->values, $change->before );
		}
	}
}
