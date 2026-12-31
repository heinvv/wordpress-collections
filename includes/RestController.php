<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Http\ChangeRoutes;
use CollectionsDashboard\Http\ChoiceRoutes;
use CollectionsDashboard\Http\CollectionRoutes;
use CollectionsDashboard\Http\ItemRoutes;
use CollectionsDashboard\Http\MediaRoutes;
use CollectionsDashboard\Http\StartRoutes;

final class RestController {

	public const NAMESPACE = 'collections-dashboard/v1';

	private array $route_areas;

	public function __construct( Settings $settings, FieldDetector $detector, Entries $entries, Permissions $permissions, Media $media, array $admin_route_classes = array() ) {
		$this->route_areas = array_merge(
			array(
				new StartRoutes( $settings, $detector, $entries, $permissions ),
				new CollectionRoutes( $detector, $entries ),
				new ItemRoutes( $entries ),
				new ChangeRoutes( $entries ),
				new ChoiceRoutes( $detector, $entries ),
				new MediaRoutes( $entries, $permissions, $media ),
			),
			$admin_route_classes
		);
	}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		foreach ( $this->route_areas as $area ) {
			$area->register();
		}
	}
}
