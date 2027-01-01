<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'wpcollections_add_to_slot' ) ) {
			return;
		}
		wpcollections_add_to_slot(
			'sidebar.bottom',
			'<a class="wpc-card" href="mailto:events@studio.example">'
			. '<span class="wpc-mark">?</span>'
			. '<span><strong class="wpc-title">Events desk</strong>Help on weekdays, 9 to 5</span>'
			. '</a>',
			20
		);
		wpcollections_add_to_slot( 'footer', '<p>Questions about events? Mail <a href="mailto:events@studio.example">events@studio.example</a>.</p>' );
		wpcollections_add_to_slot( 'review.top', collections_showcase_activity_html() );
	}
);

function collections_showcase_activity_html(): string {
	$lines = array_map(
		static fn( array $item ) => sprintf(
			'<li>%s %s <strong>%s</strong>, %s ago</li>',
			esc_html( $item['who'] ?? '' ),
			esc_html( $item['what'] ?? '' ),
			esc_html( $item['title'] ?? '' ),
			esc_html( human_time_diff( (int) ( $item['when'] ?? time() ) ) )
		),
		collections_showcase_activity()
	);
	if ( ! $lines ) {
		return '';
	}
	return '<div><span class="wpc-title">Lately</span><ul>' . implode( '', $lines ) . '</ul></div>';
}

add_filter(
	'wpcollections_slot',
	static function ( array $html_pieces, string $slot ): array {
		$administrators_know_who_to_mail = 'footer' === $slot && current_user_can( 'manage_options' );
		return $administrators_know_who_to_mail ? array() : $html_pieces;
	},
	10,
	2
);
