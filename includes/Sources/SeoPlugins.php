<?php

namespace CollectionsDashboard\Sources;

final class SeoPlugins {

	private const SEO_SOURCES_IN_ORDER_OF_PREFERENCE = array( YoastSource::class, RankMathSource::class, AioseoSource::class );

	public static function chosen(): ?string {
		foreach ( self::SEO_SOURCES_IN_ORDER_OF_PREFERENCE as $seo_source_class ) {
			if ( $seo_source_class::is_active() ) {
				return $seo_source_class;
			}
		}
		return null;
	}

	public static function is_available( string $post_type ): bool {
		$seo_source_class = self::chosen();
		return null !== $seo_source_class && $seo_source_class::is_available( $post_type );
	}

	public static function label(): ?string {
		$seo_source_class = self::chosen();
		return null === $seo_source_class ? null : $seo_source_class::LABEL;
	}
}
