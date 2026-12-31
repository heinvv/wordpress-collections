<?php

namespace CollectionsDashboard\Tests\Integration\Support;

final class OptionsPages {

	public static array $pages = array();

	public static function add( string $slug, string $title, string $capability = 'edit_posts', string $post_id = 'options' ): void {
		self::$pages[ $slug ] = array(
			'menu_slug'  => $slug,
			'page_title' => $title,
			'post_id'    => $post_id,
			'capability' => $capability,
		);
	}

	public static function forget(): void {
		self::$pages = array();
	}

	public static function matches_location( bool $result, array $rule, array $screen ): bool {
		return isset( $screen['options_page'] ) ? ( $screen['options_page'] === $rule['value'] ) === ( '!=' !== $rule['operator'] ) : $result;
	}
}
