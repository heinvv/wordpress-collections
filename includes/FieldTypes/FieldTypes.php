<?php

namespace CollectionsDashboard\FieldTypes;

use CollectionsDashboard\FieldValues;

/**
 * The field types the app can edit, by type name. A type the registry does not know is
 * treated as text. Add-ons add theirs on `wpcollections_register_field_types`.
 *
 * The registry also does what every type shares: empty values, and fields the app cannot
 * edit, which keep the value they have.
 */
final class FieldTypes {

	/** @var array<string, FieldType> */
	private array $types = array();

	private FieldType $fallback;

	private bool $asked_add_ons = false;

	public function __construct( FieldType ...$types ) {
		$this->fallback = new FallbackType();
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

	/** Adds a type for each of its names. It replaces a type added earlier for the same name. */
	public function add( FieldType $type ): void {
		foreach ( $type->names() as $name ) {
			$this->types[ $name ] = $type;
		}
	}

	public function has( string $name ): bool {
		return null !== $this->get( $name );
	}

	public function get( string $name ): ?FieldType {
		if ( ! $this->asked_add_ons && function_exists( 'do_action' ) ) {
			$this->asked_add_ons = true;
			/**
			 * Lets an add-on register a field type of its own, or replace a built-in one.
			 *
			 * @since 0.1.0
			 *
			 * @param FieldTypes $types Call add() with a FieldType.
			 */
			do_action( 'wpcollections_register_field_types', $this );
		}
		return $this->types[ $name ] ?? null;
	}

	/** The type of a field. */
	public function of( array $field ): FieldType {
		return $this->get( (string) $field['type'] ) ?? $this->fallback;
	}

	/** A stored value as the app gets it. */
	public function for_client( array $field, mixed $value ): mixed {
		if ( null === $value || '' === $value || false === $value || array() === $value ) {
			return $this->of( $field )->empty_value();
		}
		if ( ! ( $field['supported'] ?? true ) && ! $this->get( (string) $field['type'] ) ) {
			return $value;
		}
		return $this->of( $field )->for_client( $field, $value );
	}

	/** A value as the form shows it, with the sub fields of its rows. */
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

	/**
	 * Turns whatever the browser sent into a safe value of the right shape.
	 * $current is the value now in use; fields this app cannot edit may only keep it.
	 */
	public function clean( array $field, mixed $value, mixed $current = null ): mixed {
		if ( ! ( $field['supported'] ?? true ) ) {
			return self::keep_known_value( $value, $current );
		}
		if ( null === $value || '' === $value || array() === $value ) {
			return $this->of( $field )->empty_value();
		}
		return $this->of( $field )->clean( $field, $value, $current );
	}

	/** $current is the list of values this unsupported field has in the rows of the entry. */
	private static function keep_known_value( mixed $value, mixed $current ): mixed {
		foreach ( (array) $current as $known_value ) {
			if ( FieldValues::is_same( $known_value, $value ) ) {
				return $known_value;
			}
		}
		return null;
	}
}
