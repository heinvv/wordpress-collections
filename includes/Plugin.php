<?php

namespace CollectionsDashboard;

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
			new Sources\MetaSource(),
			new Sources\YoastSource( $settings ),
			new Sources\RankMathSource( $settings ),
			new Sources\AioseoSource( $settings )
		);
		$field_detector = new FieldDetector( $settings, $field_sources );
		$field_detector->register();
		$field_values   = new FieldValues( $field_sources, $field_types );
		$staged_changes = new StagedChanges();
		$permissions    = new Permissions( $field_detector );
		$entries        = new Entries( $field_detector, $field_values, $staged_changes, $permissions );
		$people         = new People( $settings );
		( new Abilities( $field_detector, $entries ) )->register();

		( new Access( $settings ) )->register();
		( new Screen( $settings ) )->register();
		$setup      = new SetupAdmin( $settings, $field_detector );
		$appearance = new AppearanceAdmin( $settings );
		( new AdminMenu( $settings ) )->register();
		$setup->register();
		$appearance->register();
		( new AdminScreen( $settings ) )->register();
		$admin_routes = new Http\AdminRoutes( $settings, $field_detector, $setup, $people, new Roles(), $appearance );
		( new RestController( $settings, $field_detector, $entries, $permissions, new Media( $permissions, $field_detector, $staged_changes ), $admin_routes ) )->register();

		add_action( 'init', array( Role::class, 'ensure' ) );
		( new WooCommerce() )->register();
		( new Elementor() )->register();
		( new FieldCustomizer() )->register();
	}
}
