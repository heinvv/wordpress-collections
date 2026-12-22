<?php

namespace CollectionsDashboard\Sources;

/**
 * The SEO plugins whose fields can fill the SEO tab, and which one does.
 *
 * Entries have one SEO tab with the fields of one plugin. A site with several SEO plugins active
 * (often for a while, when moving from one to the other) gets the fields of the first active one,
 * in this order: Yoast SEO, Rank Math, All in One SEO. Two sets of SEO titles on one tab would
 * leave people guessing which one the website shows.
 */
final class SeoPlugins {

	/** In the order they are chosen in. */
	private const SOURCES = array( YoastSource::class, RankMathSource::class, AioseoSource::class );

	/**
	 * The source of the SEO plugin that fills the SEO tab, or null without one.
	 *
	 * @return class-string<YoastSource|RankMathSource|AioseoSource>|null
	 */
	public static function chosen(): ?string {
		foreach ( self::SOURCES as $source ) {
			if ( $source::is_active() ) {
				return $source;
			}
		}
		return null;
	}

	/** Whether the chosen SEO plugin has its box in the editor of this post type, so the SEO tab can be offered. */
	public static function is_available( string $post_type ): bool {
		$source = self::chosen();
		return null !== $source && $source::is_available( $post_type );
	}

	/** The name of the chosen SEO plugin, such as "Rank Math", for the switch in Setup. */
	public static function label(): ?string {
		$source = self::chosen();
		return null === $source ? null : $source::LABEL;
	}
}
