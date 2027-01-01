<?php

defined( 'ABSPATH' ) || exit;

add_filter(
	'wpcollections_ability',
	static fn( ?array $arguments, string $name ): ?array => 'collections-dashboard/publish-changes' === $name ? null : $arguments,
	10,
	2
);

add_filter(
	'wpcollections_sign_in_page',
	static fn( bool $enabled ): bool => defined( 'COLLECTIONS_SHOWCASE_SIGNS_IN_ON_WP_LOGIN' ) && COLLECTIONS_SHOWCASE_SIGNS_IN_ON_WP_LOGIN ? false : $enabled
);

add_filter(
	'wpcollections_translation_directories',
	static function ( array $directories ): array {
		$directories[] = dirname( __DIR__ ) . '/languages';
		return $directories;
	}
);
