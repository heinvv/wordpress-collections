<?php

namespace WordPressCollections\Sources;

use WordPressCollections\WooCommerce;

/**
 * A product's prices, SKU, stock and gallery. Values are read and written through
 * WooCommerce's own product objects, never as loose meta, so WooCommerce keeps its price
 * lookups, stock status and caches up to date.
 */
final class WooCommerceSource implements FieldSource {

	public const NAME = 'woocommerce';

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return 'WooCommerce';
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( 'product' !== $post_type || ! WooCommerce::is_active() ) {
			return array();
		}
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
		return array(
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

	}

	private function field( string $name, string $type, string $label, string $meta_key, array $extra = array() ): array {
		return Field::describe(
			'woo:' . $name,
			self::NAME,
			$type,
			$label,
			$meta_key,
			array(
				'property' => $name,
				'group'    => __( 'Product data', 'wordpress-collections' ),
			) + $extra
		);
	}

	public function read( array $field, int|string $object_id ): mixed {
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
}
