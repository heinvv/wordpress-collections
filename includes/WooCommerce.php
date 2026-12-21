<?php

namespace WordPressCollections;

/**
 * Basic WooCommerce support: products become a collection with their prices, SKU, stock and
 * gallery. Those fields are a source of their own (Sources\WooCommerceSource); this class
 * names the product's WordPress fields the way WooCommerce does, keeps WooCommerce's own meta
 * keys out of the loose meta fields, checks prices and SKUs, and syncs the product after publishing.
 *
 * Only simple and external products have their prices edited here. Variations, orders and
 * coupons stay in WooCommerce.
 */
final class WooCommerce {

	public const SOURCE = Sources\WooCommerceSource::NAME;

	/** WooCommerce's own meta keys for products, kept out of the loose meta fields. */
	private const OWN_META = '/^(_price|_regular_price|_sale_price|_sale_price_dates_(from|to)|_sku|_global_unique_id|_stock|_stock_status|_manage_stock|_backorders|_low_stock_amount|_sold_individually|_weight|_length|_width|_height|_tax_status|_tax_class|_virtual|_downloadable|_downloadable_files|_download_limit|_download_expiry|_product_image_gallery|_product_attributes|_default_attributes|_upsell_ids|_crosssell_ids|_purchase_note|_product_url|_button_text|_children|_product_version|_wc_.*|total_sales|_edit_lock)$/';

	/** Fields whose value is a price, read-only for products that keep prices on their variations. */
	private const PRICE_FIELDS = array( 'woo:regular_price', 'woo:sale_price' );

	public static function is_active(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
	}

	public function register(): void {
		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
		if ( ! self::is_active() ) {
			return;
		}
		add_filter( 'wpcollections_fields', array( $this, 'fields' ), 10, 2 );
		add_filter( 'wpcollections_read_only_reason', array( $this, 'read_only_reason' ), 10, 3 );
		add_filter( 'wpcollections_entry_problems', array( $this, 'problems' ), 10, 5 );
		add_action( 'wpcollections_published', array( $this, 'sync' ), 10, 2 );
	}

	/** This plugin never touches orders, so it works with WooCommerce's order tables. */
	public function declare_compatibility(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WORDPRESS_COLLECTIONS_FILE, true );
		}
	}

	public function fields( array $fields, string $post_type ): array {
		if ( 'product' !== $post_type ) {
			return $fields;
		}
		$fields = array_values( array_filter( $fields, static fn( array $field ) => 'meta' !== $field['source'] || ! preg_match( self::OWN_META, $field['name'] ) ) );
		foreach ( $fields as &$field ) {
			if ( 'core:post_content' === $field['id'] ) {
				$field['label'] = __( 'Description', 'wordpress-collections' );
			} elseif ( 'core:post_excerpt' === $field['id'] ) {
				$field['label'] = __( 'Short description', 'wordpress-collections' );
			} elseif ( 'core:featured_image' === $field['id'] ) {
				$field['label'] = __( 'Product image', 'wordpress-collections' );
			} elseif ( 'taxonomy:product_cat' === $field['id'] ) {
				$field['listPreference'] = 2;
			} elseif ( 'taxonomy:product_brand' === $field['id'] ) {
				$field['listPreference'] = 3;
			}
		}
		unset( $field );

		return $fields;
	}

	/** Variable and grouped products keep their prices on the variations or the products they group. */
	public function read_only_reason( string $reason, array $field, int|string $object_id ): string {
		if ( '' !== $reason || ! in_array( $field['id'], self::PRICE_FIELDS, true ) ) {
			return $reason;
		}
		$product = wc_get_product( (int) $object_id );
		if ( $product && ! in_array( $product->get_type(), array( 'simple', 'external' ), true ) ) {
			return __( 'This product has its prices on its variations or grouped products. They can only be changed in WooCommerce.', 'wordpress-collections' );
		}
		return $reason;
	}

	/**
	 * The checks WooCommerce makes in its own product screen.
	 *
	 * @param array<string, string> $problems  Messages by field id.
	 * @param array<int, array>     $fields    The fields of the entry.
	 * @param array<string, mixed>  $effective Values by field key, as they would be after saving.
	 */
	public function problems( array $problems, array $fields, array $effective, string $kind, int|string $object_id ): array {
		$editable = array_column( array_filter( $fields, static fn( array $field ) => $field['supported'] ), 'id' );
		if ( 'entry' !== $kind || 'product' !== get_post_type( (int) $object_id ) ) {
			return $problems;
		}
		foreach ( self::PRICE_FIELDS as $id ) {
			if ( in_array( $id, $editable, true ) && ! isset( $problems[ $id ] ) && is_numeric( $effective[ $id ] ?? null ) && (float) $effective[ $id ] < 0 ) {
				$problems[ $id ] = __( 'A price cannot be below zero.', 'wordpress-collections' );
			}
		}
		$regular = $effective['woo:regular_price'] ?? null;
		$sale    = $effective['woo:sale_price'] ?? null;
		if ( in_array( 'woo:sale_price', $editable, true ) && ! isset( $problems['woo:sale_price'] ) && is_numeric( $sale ) && ( ! is_numeric( $regular ) || (float) $sale >= (float) $regular ) ) {
			$problems['woo:sale_price'] = __( 'The sale price must be lower than the regular price.', 'wordpress-collections' );
		}
		$sku = (string) ( $effective['woo:sku'] ?? '' );
		if ( in_array( 'woo:sku', $editable, true ) && ! isset( $problems['woo:sku'] ) && '' !== $sku ) {
			if ( ! wc_product_has_unique_sku( (int) $object_id, $sku ) ) {
				$problems['woo:sku'] = __( 'Another product already has this SKU.', 'wordpress-collections' );
			}
		}
		return $problems;
	}

	/** Saving the product once more brings its price, stock status and lookup tables in line. */
	public function sync( string $kind, int|string $object_id ): void {
		if ( 'entry' !== $kind || 'product' !== get_post_type( (int) $object_id ) ) {
			return;
		}
		$product = wc_get_product( (int) $object_id );
		if ( $product ) {
			$product->save();
			wc_delete_product_transients( $product->get_id() );
		}
	}
}
