<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\Settings;

/**
 * The field sources of the site, in the order their fields appear in the form.
 * Add-ons add theirs on `wpcollections_register_field_sources`.
 */
final class FieldSources {

	/** @var array<string, FieldSource> */
	private array $sources = array();

	private bool $asked_add_ons = false;

	/** The built-in sources, in the order their fields appear. Add-on sources follow. */
	public const BUILT_IN = array( WordPressSource::NAME, WooCommerceSource::NAME, TaxonomySource::NAME, AcfSource::NAME, MetaBoxSource::NAME, PodsSource::NAME, MetaSource::NAME, YoastSource::NAME, RankMathSource::NAME, AioseoSource::NAME );

	/** The sources that come with the plugin, in the order of BUILT_IN. The one place they are made. */
	public static function built_in( ?Settings $settings = null, ?FieldTypes $types = null ): self {
		$types ??= FieldTypes::built_in();
		return new self(
			new WordPressSource(),
			new WooCommerceSource(),
			new TaxonomySource(),
			new AcfSource( $types ),
			new MetaBoxSource( $types ),
			new PodsSource( $types ),
			new MetaSource(),
			new YoastSource( $settings ),
			new RankMathSource( $settings ),
			new AioseoSource( $settings )
		);
	}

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
			 * @since 0.1.0
			 *
			 * @param FieldSources $sources Call add() with a FieldSource.
			 */
			do_action( 'wpcollections_register_field_sources', $this );
		}
		return $this->sources;
	}
}
