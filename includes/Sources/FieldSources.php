<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\Settings;

final class FieldSources {

	private array $field_sources_by_name_in_form_order = array();

	private bool $asked_add_ons = false;

	public const BUILT_IN = array( WordPressSource::NAME, WooCommerceSource::NAME, TaxonomySource::NAME, AcfSource::NAME, MetaBoxSource::NAME, PodsSource::NAME, MetaSource::NAME, YoastSource::NAME, RankMathSource::NAME, AioseoSource::NAME );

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

	public function add( FieldSource $source ): void {
		$this->field_sources_by_name_in_form_order[ $source->name() ] = $source;
	}

	public function get( string $name ): ?FieldSource {
		return $this->all()[ $name ] ?? null;
	}

	public function all(): array {
		if ( ! $this->asked_add_ons && function_exists( 'do_action' ) ) {
			$this->asked_add_ons = true;
			do_action( 'wpcollections_register_field_sources', $this );
		}
		return $this->field_sources_by_name_in_form_order;
	}
}
