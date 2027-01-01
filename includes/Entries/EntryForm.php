<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Sources\MetaSource;

final class EntryForm {

	public function __construct( private FieldValues $values ) {}

	public function fields( Item $item ): array {
		$object_id = $item->object_id();
		$fields    = $this->settle_conditions( $item, array_values( array_filter( $item->fields(), static fn( array $field ) => $field['inForm'] ) ) );
		foreach ( $fields as &$field ) {
			$field['notice'] = $field['supported']
				? $this->read_only_reason( $field, $object_id, (string) $item->collection() )
				: ( $field['notice'] ?? __( 'This kind of field can only be changed in WordPress.', 'collections-dashboard' ) );
			if ( $field['notice'] ) {
				$field['supported'] = false;
			}
		}
		return $fields;
	}

	private function settle_conditions( Item $item, array $fields ): array {
		$field_keys_in_form = array_column( $fields, 'key' );
		$terms_outside_form = array();
		foreach ( $item->fields() as $field ) {
			if ( 'taxonomy' === $field['source'] && ! in_array( $field['key'], $field_keys_in_form, true ) ) {
				$terms                               = $item->object_id() ? $this->values->read( $field, $item->object_id() ) : array();
				$terms_outside_form[ $field['key'] ] = is_array( $terms ) ? $terms : array();
			}
		}
		return Conditions::settle_fields( $fields, $terms_outside_form );
	}

	private function read_only_reason( array $field, int|string $object_id, string $post_type ): string {
		return (string) apply_filters( 'wpcollections_read_only_reason', $this->own_read_only_reason( $field, $object_id, $post_type ), $field, $object_id );
	}

	private function own_read_only_reason( array $field, int|string $object_id, string $post_type ): string {
		if ( MetaSource::NAME === $field['source'] ) {
			$reason = MetaSource::read_only_reason( $field, $object_id, $post_type );
			if ( '' !== $reason ) {
				return $reason;
			}
		}
		if ( 'core:post_author' === $field['id'] && ! self::may_change_who_wrote_it( $post_type ) ) {
			return __( 'Only people who may change everyone\'s entries can choose who wrote it.', 'collections-dashboard' );
		}
		if ( 'core:post_content' === $field['id'] ) {
			if ( 'builder' === get_post_meta( (int) $object_id, '_elementor_edit_mode', true ) ) {
				return __( 'This page is designed in Elementor. Anything without a field here can only be changed there.', 'collections-dashboard' );
			}
			if ( has_blocks( (int) $object_id ) ) {
				return __( 'This content is made with blocks. It can only be changed in WordPress.', 'collections-dashboard' );
			}
		}
		if ( 'flexible_content' === $field['type'] && self::has_changed_layouts( $field, $object_id ) ) {
			return __( 'Some sections here are switched off or renamed. They can only be changed in WordPress.', 'collections-dashboard' );
		}
		if ( in_array( $field['type'], array( 'wysiwyg', 'textarea' ), true ) && ! current_user_can( 'unfiltered_html' ) ) {
			$value = $this->values->read( $field, $object_id );
			if ( is_string( $value ) && preg_match( '/<(iframe|script|style|form|input|object|embed|svg)\b/i', $value ) ) {
				return __( 'This text contains embedded code, such as a video or a form. An administrator can change it.', 'collections-dashboard' );
			}
		}
		return '';
	}

	private static function may_change_who_wrote_it( string $post_type ): bool {
		$capability_to_edit_others = get_post_type_object( $post_type )?->cap->edit_others_posts ?? 'edit_others_posts';
		return Permissions::has_full_access() || current_user_can( $capability_to_edit_others );
	}

	private static function has_changed_layouts( array $field, int|string $object_id ): bool {
		$layout_meta = is_string( $object_id )
			? get_option( '_' . $object_id . '_' . $field['name'] . '_layout_meta' )
			: get_post_meta( $object_id, '_' . $field['name'] . '_layout_meta', true );
		return is_array( $layout_meta ) && array_filter( $layout_meta );
	}
}
