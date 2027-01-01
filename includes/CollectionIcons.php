<?php

namespace CollectionsDashboard;

final class CollectionIcons {

	public const CHOICES = array(
		'dashicons-admin-post',
		'dashicons-admin-page',
		'dashicons-calendar-alt',
		'dashicons-tickets-alt',
		'dashicons-cart',
		'dashicons-products',
		'dashicons-store',
		'dashicons-money-alt',
		'dashicons-location',
		'dashicons-location-alt',
		'dashicons-admin-home',
		'dashicons-building',
		'dashicons-groups',
		'dashicons-businessperson',
		'dashicons-admin-users',
		'dashicons-id',
		'dashicons-book',
		'dashicons-book-alt',
		'dashicons-welcome-learn-more',
		'dashicons-portfolio',
		'dashicons-format-gallery',
		'dashicons-format-image',
		'dashicons-camera',
		'dashicons-video-alt3',
		'dashicons-format-audio',
		'dashicons-microphone',
		'dashicons-megaphone',
		'dashicons-media-document',
		'dashicons-clipboard',
		'dashicons-list-view',
		'dashicons-testimonial',
		'dashicons-format-quote',
		'dashicons-format-chat',
		'dashicons-email',
		'dashicons-phone',
		'dashicons-star-filled',
		'dashicons-heart',
		'dashicons-awards',
		'dashicons-food',
		'dashicons-coffee',
		'dashicons-car',
		'dashicons-airplane',
		'dashicons-palmtree',
		'dashicons-pets',
		'dashicons-games',
		'dashicons-hammer',
		'dashicons-admin-tools',
		'dashicons-lightbulb',
		'dashicons-chart-bar',
		'dashicons-tag',
		'dashicons-category',
		'dashicons-superhero',
	);

	private const ICONS_OF_BUILT_IN_POST_TYPES = array(
		'post' => 'dashicons-admin-post',
		'page' => 'dashicons-admin-page',
	);

	public function __construct( private Settings $settings ) {}

	public function of( string $post_type ): string {
		$chosen = $this->settings->collection_icon( $post_type );
		return '' !== $chosen ? $chosen : self::from_wordpress( $post_type );
	}

	public static function from_wordpress( string $post_type ): string {
		if ( isset( self::ICONS_OF_BUILT_IN_POST_TYPES[ $post_type ] ) ) {
			return self::ICONS_OF_BUILT_IN_POST_TYPES[ $post_type ];
		}
		$menu_icon = (string) ( get_post_type_object( $post_type )->menu_icon ?? '' );
		if ( str_starts_with( $menu_icon, 'dashicons-' ) ) {
			return sanitize_html_class( $menu_icon );
		}
		if ( str_starts_with( $menu_icon, 'data:image/svg+xml;base64,' ) ) {
			return $menu_icon;
		}
		return wp_http_validate_url( $menu_icon ) ? esc_url_raw( $menu_icon ) : '';
	}

	public static function chosen_or_empty( mixed $sent ): string {
		return in_array( $sent, self::CHOICES, true ) ? $sent : '';
	}
}
