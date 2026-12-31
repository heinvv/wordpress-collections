<?php

namespace CollectionsDashboard\FieldTypes;

final class ChoiceType extends BasicType {

	public function names(): array {
		return array( 'select', 'radio', 'button_group', 'checkbox' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$choices = array_map( 'strval', array_values( (array) $value ) );
		return 'checkbox' === $field['type'] ? $choices : self::one_or_many( $field, $choices );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$offered_or_in_use_choices = array_merge( array_column( $field['choices'] ?? array(), 'value' ), array_map( 'strval', array_filter( (array) $current, 'is_scalar' ) ) );
		$chosen                    = array();
		foreach ( (array) $value as $choice ) {
			$choice = (string) self::scalar( $choice );
			if ( in_array( $choice, $offered_or_in_use_choices, true ) ) {
				$chosen[] = $choice;
			} elseif ( ! empty( $field['allowCustom'] ) ) {
				$chosen[] = sanitize_text_field( $choice );
			}
		}
		return self::one_or_many( $field, $chosen );
	}
}
