<?php

namespace CollectionsDashboard;

final class Plugin {

	public static function start(): void {
		$settings       = new Settings();
		$field_types    = FieldTypes\FieldTypes::built_in();
		$field_sources  = Sources\FieldSources::built_in( $settings, $field_types );
		$field_detector = new FieldDetector( $settings, $field_sources );
		$field_detector->register();
		$field_values   = new FieldValues( $field_sources, $field_types );
		$staged_changes = new StagedChanges();
		$permissions    = new Permissions( $field_detector );
		$entries        = new Entries( $field_detector, $field_values, $staged_changes, $permissions );
		$entries->preview_changes()->register();
		$people         = new People( $settings );
		( new Abilities( $field_detector, $entries ) )->register();
		( new AppearanceAbilities() )->register();

		( new Access( $settings ) )->register();
		( new Screen( $settings ) )->register();
		$setup      = new SetupAdmin( $settings, $field_detector );
		$appearance = new AppearanceAdmin( $settings );
		( new AdminMenu( $settings ) )->register();
		$setup->register();
		( new SetupGuide() )->register();
		$appearance->register();
		( new AdminScreen( $settings ) )->register();
		$admin_routes = array(
			new Http\SetupRoutes( $settings, $field_detector, $setup, new SetupListPreview( $field_values ) ),
			new Http\PermissionsRoutes( $settings, $people, new Roles() ),
			new Http\SetupGuideRoutes( $settings, $setup, new Roles() ),
			new Http\AppearanceRoutes( $settings, $field_detector, $appearance ),
		);
		( new RestController( $settings, $field_detector, $entries, $permissions, new Media( $permissions, $field_detector, $staged_changes ), $admin_routes ) )->register();

		add_action( 'init', array( Role::class, 'ensure' ) );
		( new WooCommerce() )->register();
		( new Elementor() )->register();
		( new FieldCustomizer() )->register();
		( new SlotContent() )->register();
	}
}
