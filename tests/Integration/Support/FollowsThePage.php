<?php

namespace CollectionsDashboard\Tests\Integration\Support;

trait FollowsThePage {

	private const HEADERS_ALREADY_SENT = 'Cannot modify header information';

	protected function stop_at_redirects(): void {
		add_filter(
			'wp_redirect',
			static function ( string $location ): never {
				throw new PageLeft( $location );
			}
		);
	}

	protected function stop_at( string $hook ): void {
		add_action(
			$hook,
			static function (): never {
				throw new PageLeft( 'drawn' );
			}
		);
	}

	protected function without_header_warnings( callable $action ): void {
		set_error_handler( static fn( int $level, string $message ): bool => str_contains( $message, self::HEADERS_ALREADY_SENT ), E_WARNING );
		try {
			$action();
		} finally {
			restore_error_handler();
		}
	}

	protected function where_it_goes( callable $action ): string {
		try {
			$this->without_header_warnings( $action );
		} catch ( PageLeft $left ) {
			return $left->getMessage();
		}
		$this->fail( 'Expected the page to send people elsewhere.' );
	}

	protected function page_drawn_by( callable $action ): string {
		ob_start();
		try {
			$this->without_header_warnings( $action );
		} catch ( PageLeft $left ) {
			$this->assertSame( 'drawn', $left->getMessage(), 'Expected a page, not a redirect.' );
			return (string) ob_get_contents();
		} finally {
			ob_end_clean();
		}
		$this->fail( 'Expected the page to be drawn.' );
	}
}
