<?php

namespace WordPressCollections;

final class Plugin {

	public static function start(): void {
		$settings       = new Settings();
		$field_types    = FieldTypes\FieldTypes::built_in();
		$field_sources  = new Sources\FieldSources(
			new Sources\WordPressSource(),
			new Sources\WooCommerceSource(),
			new Sources\TaxonomySource(),
			new Sources\AcfSource( $field_types ),
			new Sources\MetaBoxSource( $field_types ),
			new Sources\PodsSource( $field_types ),
			new Sources\MetaSource()
		);
		$field_detector = new FieldDetector( $settings, $field_sources );
		$field_detector->register();
		$field_values   = new FieldValues( $field_sources, $field_types );
		$staged_changes = new StagedChanges();
		$permissions    = new Permissions( $field_detector );
		$entries        = new Entries( $settings, $field_detector, $field_values, $staged_changes, $permissions );
		$people         = new People( $settings );
		( new Abilities( $field_detector, $entries ) )->register();

		( new Access( $settings ) )->register();
		( new Screen( $settings ) )->register();
		( new AdminMenu( $settings, $people, new Roles() ) )->register();
		( new SetupAdmin( $settings, $field_detector ) )->register();
		( new AppearanceAdmin( $settings ) )->register();
		( new RestController( $settings, $field_detector, $field_values, $staged_changes, $entries, $permissions, new Media( $permissions ) ) )->register();

		add_action( 'init', array( Role::class, 'ensure' ) );
		( new WooCommerce() )->register();
		( new FieldCustomizer() )->register();
	}
}
