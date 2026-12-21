<?php

namespace WordPressCollections;

/**
 * Basic WooCommerce support: products become a collection with their prices, SKU, stock and
 * gallery. Values are read and written through WooCommerce's own product objects, never as
 * loose meta, so WooCommerce keeps its price lookups, stock status and caches up to date.
 *
 * Only simple and external products have their prices edited here. Variations, orders and
 * coupons stay in WooCommerce.
 */
final class WooCommerce {

	public const SOURCE = 'woocommerce';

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
		add_filter( 'wpcollections_read_value', array( $this, 'read' ), 10, 3 );
		add_action( 'wpcollections_write_value', array( $this, 'write' ), 10, 3 );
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

		// Prices look the way the shop shows them: its number of decimals, and its currency symbol on its side.
		$position   = (string) get_option( 'woocommerce_currency_pos', 'left' );
		$price      = array(
			str_starts_with( $position, 'right' ) ? 'append' : 'prepend' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
			'isAffixAttached' => ! str_ends_with( $position, '_space' ),
			'decimals'        => wc_get_price_decimals(),
			'min'             => 0,
			'step'            => 'any',
		);
		$tracked    = array( array( array( 'field' => 'woo:manage_stock', 'operator' => '==', 'value' => 'yes' ) ) );
		$untracked  = array( array( array( 'field' => 'woo:manage_stock', 'operator' => '!=', 'value' => 'yes' ) ) );
		$statuses   = array();
		foreach ( wc_get_product_stock_status_options() as $value => $label ) {
			$statuses[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}
		$own = array(
			$this->field( 'regular_price', 'number', __( 'Regular price', 'wordpress-collections' ), '_regular_price', $price + array( 'listPreference' => 0 ) ),
			$this->field( 'sale_price', 'number', __( 'Sale price', 'wordpress-collections' ), '_sale_price', $price + array( 'listPreference' => 1, 'instructions' => __( 'Leave empty when the product is not on sale.', 'wordpress-collections' ) ) ),
			$this->field( 'sku', 'text', __( 'SKU', 'wordpress-collections' ), '_sku', array( 'listPreference' => 2, 'instructions' => __( 'Stock keeping unit: a code that is unique to this product.', 'wordpress-collections' ) ) ),
			$this->field(
				'manage_stock',
				'select',
				__( 'Stock', 'wordpress-collections' ),
				'_manage_stock',
				array(
					'choices'       => array(
						array( 'value' => 'no', 'label' => __( 'Set the status by hand', 'wordpress-collections' ) ),
						array( 'value' => 'yes', 'label' => __( 'Count the quantity', 'wordpress-collections' ) ),
					),
					'default_value'  => 'no',
					'listPreference' => null,
				)
			),
			$this->field( 'stock_quantity', 'number', __( 'Quantity in stock', 'wordpress-collections' ), '_stock', array( 'step' => 1, 'conditions' => $tracked, 'listPreference' => null ) ),
			$this->field( 'stock_status', 'select', __( 'Stock status', 'wordpress-collections' ), '_stock_status', array( 'choices' => $statuses, 'conditions' => $untracked, 'listPreference' => -9 ) ),
			$this->field( 'gallery', 'gallery', __( 'Product gallery', 'wordpress-collections' ), '_product_image_gallery', array( 'multiple' => true, 'mimeTypes' => 'jpg, jpeg, png, gif, webp, avif' ) ),
		);

		// Right after the WordPress fields, before the categories and any ACF fields.
		$position = 0;
		foreach ( $fields as $index => $field ) {
			if ( 'wordpress' === $field['source'] ) {
				$position = $index + 1;
			}
		}
		array_splice( $fields, $position, 0, $own );
		return $fields;
	}

	private function field( string $name, string $type, string $label, string $meta_key, array $extra = array() ): array {
		return array_merge(
			array(
				'id'             => 'woo:' . $name,
				'key'            => 'woo:' . $name,
				'source'         => self::SOURCE,
				'type'           => $type,
				'label'          => $label,
				'name'           => $meta_key,
				'property'       => $name,
				'group'          => __( 'Product data', 'wordpress-collections' ),
				'section'        => '',
				'instructions'   => '',
				'required'       => false,
				'supported'      => true,
				'shownByDefault' => true,
				'multiple'       => false,
				'conditions'     => array(),
			),
			$extra
		);
	}

	public function read( mixed $value, array $field, int|string $object_id ): mixed {
		if ( self::SOURCE !== $field['source'] ) {
			return $value;
		}
		$product = wc_get_product( (int) $object_id );
		if ( ! $product ) {
			return null;
		}
		return match ( $field['property'] ) {
			'regular_price' => $product->get_regular_price( 'edit' ),
			'sale_price' => $product->get_sale_price( 'edit' ),
			'sku' => $product->get_sku( 'edit' ),
			'manage_stock' => $product->get_manage_stock( 'edit' ) ? 'yes' : 'no',
			'stock_quantity' => null === $product->get_stock_quantity( 'edit' ) ? null : (string) wc_stock_amount( $product->get_stock_quantity( 'edit' ) ),
			'stock_status' => $product->get_stock_status( 'edit' ),
			'gallery' => $product->get_gallery_image_ids( 'edit' ),
			default => null,
		};
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( self::SOURCE !== $field['source'] ) {
			return;
		}
		$product = wc_get_product( (int) $object_id );
		if ( ! $product ) {
			return;
		}
		try {
			match ( $field['property'] ) {
				'regular_price' => $product->set_regular_price( null === $value ? '' : wc_format_decimal( $value ) ),
				'sale_price' => $product->set_sale_price( null === $value ? '' : wc_format_decimal( $value ) ),
				'sku' => $product->set_sku( (string) $value ),
				'manage_stock' => $product->set_manage_stock( 'yes' === $value ),
				'stock_quantity' => $product->set_stock_quantity( null === $value ? null : wc_stock_amount( $value ) ),
				'stock_status' => $product->set_stock_status( (string) ( $value ?? 'instock' ) ),
				'gallery' => $product->set_gallery_image_ids( array_map( 'intval', (array) $value ) ),
				default => null,
			};
			$product->save();
		} catch ( \WC_Data_Exception $exception ) {
			// Checked before saving; a SKU taken in the meantime is the one way to get here.
			// The other changes of the entry are still published.
			return;
		}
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
