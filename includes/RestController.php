<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Http\AdminRoutes;
use CollectionsDashboard\Http\ChangeRoutes;
use CollectionsDashboard\Http\ChoiceRoutes;
use CollectionsDashboard\Http\CollectionRoutes;
use CollectionsDashboard\Http\ItemRoutes;
use CollectionsDashboard\Http\MediaRoutes;
use CollectionsDashboard\Http\Routes;
use CollectionsDashboard\Http\StartRoutes;

/** The REST API of the app, the only door to the data. Each area has its own class in Http/. */
final class RestController {

	public const NAMESPACE = 'collections-dashboard/v1';

	/** @var Routes[] */
	private array $areas;

	/** @param AdminRoutes[] $admin The routes of the settings screens in wp-admin, one class per screen. */
	public function __construct( Settings $settings, FieldDetector $detector, Entries $entries, Permissions $permissions, Media $media, array $admin = array() ) {
		$this->areas = array_merge(
			array(
				new StartRoutes( $settings, $detector, $entries, $permissions ),
				new CollectionRoutes( $detector, $entries ),
				new ItemRoutes( $entries ),
				new ChangeRoutes( $entries ),
				new ChoiceRoutes( $detector, $entries ),
				new MediaRoutes( $entries, $permissions, $media ),
			),
			$admin
		);
	}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		foreach ( $this->areas as $area ) {
			$area->register();
		}
	}
}
