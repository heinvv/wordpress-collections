<?php

namespace WordPressCollections\Sources;

/**
 * The field sources of the site, in the order their fields appear in the form.
 * Add-ons add theirs on `wpcollections_register_field_sources`.
 */
final class FieldSources {

	/** @var array<string, FieldSource> */
	private array $sources = array();

	private bool $asked_add_ons = false;

	public function __construct( FieldSource ...$sources ) {
		foreach ( $sources as $source ) {
			$this->add( $source );
		}
	}

	/** Adds a source after the others. A source with the same name replaces the earlier one. */
	public function add( FieldSource $source ): void {
		$this->sources[ $source->name() ] = $source;
	}

	public function get( string $name ): ?FieldSource {
		return $this->all()[ $name ] ?? null;
	}

	/** @return array<string, FieldSource> */
	public function all(): array {
		if ( ! $this->asked_add_ons && function_exists( 'do_action' ) ) {
			$this->asked_add_ons = true;
			/**
			 * Lets an add-on register a field source of its own.
			 *
			 * @param FieldSources $sources Call add() with a FieldSource.
			 */
			do_action( 'wpcollections_register_field_sources', $this );
		}
		return $this->sources;
	}
}
