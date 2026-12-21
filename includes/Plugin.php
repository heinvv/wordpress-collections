<?php

namespace WordPressCollections;

final class Plugin {

	public static function start(): void {
		$settings       = new Settings();
		$field_detector = new FieldDetector( $settings );
		$field_detector->register();
		$field_values   = new FieldValues();
		$staged_changes = new StagedChanges();
		$entries        = new Entries( $settings, $field_detector, $field_values, $staged_changes );
		$people         = new People( $settings );
		( new Abilities( $field_detector, $entries ) )->register();

		( new Access( $settings ) )->register();
		( new Screen( $settings ) )->register();
		( new AdminMenu( $settings, $people ) )->register();
		( new RestController( $settings, $field_detector, $field_values, $staged_changes, $entries ) )->register();

		add_action( 'init', array( Role::class, 'ensure' ) );
		( new WooCommerce() )->register();
		( new FieldCustomizer() )->register();
		( new Appearance() )->register();
	}
}
