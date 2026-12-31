<?php

namespace CollectionsDashboard\FieldTypes;

use CollectionsDashboard\FieldValues;

final class FieldTypes {

	private array $field_types_by_name = array();

	private FieldType $text_type_for_unknown_names;

	private bool $asked_add_ons = false;

	public function __construct( FieldType ...$types ) {
		$this->text_type_for_unknown_names = new FallbackType();
		foreach ( $types as $type ) {
			$this->add( $type );
		}
	}

	public static function built_in(): self {
		$types = new self(
			new TextType(),
			new TrueFalseType(),
			new NumberType(),
			new EmailType(),
			new UrlType(),
			new ColorType(),
			new DateType(),
			new ChoiceType(),
			new LinkType(),
			new MediaType(),
			new GalleryType(),
			new TermsType(),
			new UserType(),
			new PostType(),
			new PageLinkType()
		);
		$types->add( new GroupType( $types ) );
		$types->add( new RepeaterType( $types ) );
		$types->add( new FlexibleContentType( $types ) );
		return $types;
	}

	public function add( FieldType $type ): void {
		foreach ( $type->names() as $name ) {
			$this->field_types_by_name[ $name ] = $type;
		}
	}

	public function has( string $name ): bool {
		return null !== $this->get( $name );
	}

	public function get( string $name ): ?FieldType {
		if ( ! $this->asked_add_ons && function_exists( 'do_action' ) ) {
			$this->asked_add_ons = true;
			do_action( 'wpcollections_register_field_types', $this );
		}
		return $this->field_types_by_name[ $name ] ?? null;
	}

	public function of( array $field ): FieldType {
		return $this->get( (string) $field['type'] ) ?? $this->text_type_for_unknown_names;
	}

	public function for_client( array $field, mixed $value ): mixed {
		$is_empty_value = null === $value || '' === $value || false === $value || array() === $value;
		if ( $is_empty_value ) {
			return $this->of( $field )->empty_value();
		}
		$app_cannot_edit_field = ! ( $field['supported'] ?? true );
		if ( $app_cannot_edit_field && ! $this->get( (string) $field['type'] ) ) {
			return $value;
		}
		return $this->of( $field )->for_client( $field, $value );
	}

	public function for_form( array $field, mixed $value ): mixed {
		if ( null === $value || ! ( $field['supported'] ?? true ) ) {
			return $value;
		}
		$type = $this->of( $field );
		return $type->map_rows(
			$field,
			$type->for_form( $field, $value ),
			function ( array $sub_fields, mixed $row ): mixed {
				if ( ! is_array( $row ) ) {
					return $row;
				}
				foreach ( $sub_fields as $sub_field ) {
					if ( array_key_exists( $sub_field['key'], $row ) ) {
						$row[ $sub_field['key'] ] = $this->for_form( $sub_field, $row[ $sub_field['key'] ] );
					}
				}
				return $row;
			}
		);
	}

	public function clean( array $field, mixed $value, mixed $current = null ): mixed {
		$app_cannot_edit_field = ! ( $field['supported'] ?? true );
		if ( $app_cannot_edit_field ) {
			return self::value_if_already_in_entry_rows( $value, $current );
		}
		if ( null === $value || '' === $value || array() === $value ) {
			return $this->of( $field )->empty_value();
		}
		return $this->of( $field )->clean( $field, $value, $current );
	}

	private static function value_if_already_in_entry_rows( mixed $value, mixed $values_in_entry_rows ): mixed {
		foreach ( (array) $values_in_entry_rows as $known_value ) {
			if ( FieldValues::is_same( $known_value, $value ) ) {
				return $known_value;
			}
		}
		return null;
	}
}
