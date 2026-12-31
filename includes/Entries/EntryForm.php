<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Sources\MetaSource;

/** The fields someone may see and change, with the reason when a field is read-only. */
final class EntryForm {

	public function __construct( private FieldValues $values ) {}

	public function fields( Item $item ): array {
		$object_id = $item->object_id();
		$fields    = $this->with_known_terms( $item, array_values( array_filter( $item->fields(), static fn( array $field ) => $field['inForm'] ) ) );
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

	/**
	 * A field group can depend on terms that are not in the form, such as categories that Setup
	 * leaves out. The saved terms decide those, as in the WordPress editor; fields that
	 * cannot show for this entry are left out.
	 */
	private function with_known_terms( Item $item, array $fields ): array {
		$in_form = array_column( $fields, 'key' );
		$known   = array();
		foreach ( $item->fields() as $field ) {
			if ( 'taxonomy' === $field['source'] && ! in_array( $field['key'], $in_form, true ) ) {
				$terms                  = $item->object_id() ? $this->values->read( $field, $item->object_id() ) : array();
				$known[ $field['key'] ] = is_array( $terms ) ? $terms : array();
			}
		}
		return Conditions::settle_fields( $fields, $known );
	}

	private function read_only_reason( array $field, int|string $object_id, string $post_type ): string {
		/**
		 * Lets a plugin make a field read-only for one entry. Return the reason, or '' to leave it editable.
		 *
		 * @since 0.1.0
		 */
		return (string) apply_filters( 'wpcollections_read_only_reason', $this->own_read_only_reason( $field, $object_id, $post_type ), $field, $object_id );
	}

	private function own_read_only_reason( array $field, int|string $object_id, string $post_type ): string {
		if ( MetaSource::NAME === $field['source'] ) {
			$reason = MetaSource::read_only_reason( $field, $object_id, $post_type );
			if ( '' !== $reason ) {
				return $reason;
			}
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

	private static function has_changed_layouts( array $field, int|string $object_id ): bool {
		$layout_meta = is_string( $object_id )
			? get_option( '_' . $object_id . '_' . $field['name'] . '_layout_meta' )
			: get_post_meta( $object_id, '_' . $field['name'] . '_layout_meta', true );
		return is_array( $layout_meta ) && array_filter( $layout_meta );
	}
}
