<?php

namespace CollectionsDashboard;

final class SlotContent {

	private const OPTION_NAME = 'wpcollections_slot_content';

	public const SLOTS_TO_FILL_WITHOUT_CODE = array( 'sidebar.top', 'sidebar.bottom', 'header', 'footer', 'collection.top', 'entry.top', 'review.top' );

	private const MADE_BY_SLOT = 'sidebar.bottom';

	private const MADE_BY_COMES_BEFORE_OTHER_CONTENT = 5;

	private const NAME_MAX_LENGTH = 60;

	private const LINE_MAX_LENGTH = 120;

	public function register(): void {
		add_action( 'init', array( self::class, 'add_to_slots' ), 20 );
	}

	public static function clean( mixed $content ): array {
		$content   = is_array( $content ) ? $content : array();
		$made_by   = is_array( $content['madeBy'] ?? null ) ? $content['madeBy'] : array();
		$sent_html = is_array( $content['html'] ?? null ) || is_object( $content['html'] ?? null ) ? (array) $content['html'] : array();
		$html      = array();
		foreach ( self::SLOTS_TO_FILL_WITHOUT_CODE as $slot ) {
			$cleaned = is_string( $sent_html[ $slot ] ?? null ) ? trim( wp_kses_post( $sent_html[ $slot ] ) ) : '';
			if ( '' !== $cleaned ) {
				$html[ $slot ] = $cleaned;
			}
		}
		$logo = is_numeric( $made_by['logo'] ?? null ) && wp_attachment_is_image( (int) $made_by['logo'] ) ? (int) $made_by['logo'] : 0;
		return array(
			'madeBy' => array(
				'name' => self::short_text( $made_by['name'] ?? '', self::NAME_MAX_LENGTH ),
				'line' => self::short_text( $made_by['line'] ?? '', self::LINE_MAX_LENGTH ),
				'url'  => is_string( $made_by['url'] ?? null ) ? esc_url_raw( trim( $made_by['url'] ), array( 'http', 'https', 'mailto' ) ) : '',
				'logo' => $logo,
			),
			'html'   => (object) $html,
		);
	}

	private static function short_text( mixed $text, int $max_length ): string {
		return is_string( $text ) ? mb_substr( sanitize_text_field( $text ), 0, $max_length ) : '';
	}

	public static function stored(): array {
		return self::clean( get_option( self::OPTION_NAME, array() ) );
	}

	public static function save( mixed $content ): void {
		update_option( self::OPTION_NAME, self::clean( $content ), true );
	}

	public static function logo_url( int $logo ): ?string {
		return $logo ? ( wp_get_attachment_image_url( $logo, 'thumbnail' ) ?: null ) : null;
	}

	public static function add_to_slots(): void {
		$stored  = self::stored();
		$made_by = self::made_by_card( $stored['madeBy'] );
		if ( '' !== $made_by ) {
			Slots::add( self::MADE_BY_SLOT, $made_by, self::MADE_BY_COMES_BEFORE_OTHER_CONTENT );
		}
		foreach ( (array) $stored['html'] as $slot => $html ) {
			Slots::add( $slot, $html );
		}
	}

	public static function made_by_card( array $made_by ): string {
		if ( '' === $made_by['name'] ) {
			return '';
		}
		$logo_url = self::logo_url( $made_by['logo'] );
		$mark     = $logo_url
			? '<span class="wpc-mark"><img src="' . esc_url( $logo_url ) . '" alt=""></span>'
			: '<span class="wpc-mark">' . esc_html( mb_strtoupper( mb_substr( $made_by['name'], 0, 1 ) ) ) . '</span>';
		$text     = '<span><strong class="wpc-title">' . esc_html( $made_by['name'] ) . '</strong>' . esc_html( $made_by['line'] ) . '</span>';
		if ( '' === $made_by['url'] ) {
			return '<div class="wpc-card">' . $mark . $text . '</div>';
		}
		$opens_elsewhere = str_starts_with( $made_by['url'], 'mailto:' ) ? '' : ' target="_blank" rel="noreferrer"';
		return '<a class="wpc-card" href="' . esc_url( $made_by['url'] ) . '"' . $opens_elsewhere . '>' . $mark . $text . '</a>';
	}
}
