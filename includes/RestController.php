<?php

namespace WordPressCollections;

use WordPressCollections\Http\ChangeRoutes;
use WordPressCollections\Http\ChoiceRoutes;
use WordPressCollections\Http\CollectionRoutes;
use WordPressCollections\Http\ItemRoutes;
use WordPressCollections\Http\MediaRoutes;
use WordPressCollections\Http\Routes;
use WordPressCollections\Http\StartRoutes;

/** The REST API of the app, the only door to the data. Each area has its own class in Http/. */
final class RestController {

	public const NAMESPACE = 'wordpress-collections/v1';

	/** @var Routes[] */
	private array $areas;

	public function __construct( Settings $settings, FieldDetector $detector, Entries $entries, Permissions $permissions, Media $media ) {
		$this->areas = array(
			new StartRoutes( $settings, $detector, $entries, $permissions ),
			new CollectionRoutes( $detector, $entries ),
			new ItemRoutes( $entries ),
			new ChangeRoutes( $entries ),
			new ChoiceRoutes( $detector, $entries ),
			new MediaRoutes( $entries, $permissions, $media ),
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
