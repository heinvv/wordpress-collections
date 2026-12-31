<?php

namespace CollectionsDashboard\Sources;

final class SeoPlugins {

	private const SEO_SOURCES_IN_ORDER_ON_THE_TAB = array( YoastSource::class, RankMathSource::class, AioseoSource::class );

	private const SECTION_SEPARATOR = ' · ';

	public static function active(): array {
		return array_values( array_filter( self::SEO_SOURCES_IN_ORDER_ON_THE_TAB, static fn( string $seo_source_class ) => $seo_source_class::is_active() ) );
	}

	public static function fills_the_tab( string $seo_source_class ): bool {
		return in_array( $seo_source_class, self::active(), true );
	}

	public static function is_available( string $post_type ): bool {
		foreach ( self::active() as $seo_source_class ) {
			if ( $seo_source_class::is_available( $post_type ) ) {
				return true;
			}
		}
		return false;
	}

	public static function label(): ?string {
		$labels = array_map( static fn( string $seo_source_class ) => $seo_source_class::LABEL, self::active() );
		return $labels ? wp_sprintf_l( '%l', $labels ) : null;
	}

	public static function section( string $seo_plugin_label, string $section_within_the_plugin ): string {
		$several_plugins_share_the_tab = count( self::active() ) > 1;
		if ( ! $several_plugins_share_the_tab ) {
			return $section_within_the_plugin;
		}
		return '' === $section_within_the_plugin ? $seo_plugin_label : $seo_plugin_label . self::SECTION_SEPARATOR . $section_within_the_plugin;
	}
}
