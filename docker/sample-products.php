<?php
/**
 * Sample WooCommerce products for the local site, run by setup.sh: a simple product, one on
 * sale with a counted stock, one out of stock and a variable product (whose prices stay in
 * WooCommerce). Does nothing without WooCommerce or when products exist already.
 */

if ( ! function_exists( 'wc_get_product' ) || get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
	return;
}

$category = wp_insert_term( 'Mugs', 'product_cat' );
$category = is_wp_error( $category ) ? (int) $category->get_error_data() : (int) $category['term_id'];

$make = static function ( WC_Product $product, array $props ) use ( $category ): void {
	$product->set_props( $props + array( 'status' => 'publish', 'category_ids' => array( $category ) ) );
	$product->save();
};

$make( new WC_Product_Simple(), array( 'name' => 'Enamel mug', 'sku' => 'MUG-ENAMEL', 'regular_price' => '14.50', 'short_description' => 'A light mug for camping trips.' ) );
$make( new WC_Product_Simple(), array( 'name' => 'Stoneware mug', 'sku' => 'MUG-STONE', 'regular_price' => '22', 'sale_price' => '18', 'manage_stock' => true, 'stock_quantity' => 12 ) );
$make( new WC_Product_Simple(), array( 'name' => 'Glass mug', 'sku' => 'MUG-GLASS', 'regular_price' => '9.95', 'stock_status' => 'outofstock' ) );

$variable = new WC_Product_Variable();
$make( $variable, array( 'name' => 'Mug with a name', 'sku' => 'MUG-NAME' ) );
foreach ( array( 'Small' => '16', 'Large' => '19' ) as $size => $price ) {
	$variation = new WC_Product_Variation();
	$variation->set_props( array( 'parent_id' => $variable->get_id(), 'regular_price' => $price, 'attributes' => array( 'size' => $size ), 'status' => 'publish' ) );
	$variation->save();
}
$attribute = new WC_Product_Attribute();
$attribute->set_name( 'size' );
$attribute->set_options( array( 'Small', 'Large' ) );
$attribute->set_variation( true );
$attribute->set_visible( true );
$variable->set_attributes( array( $attribute ) );
$variable->save();
WC_Product_Variable::sync( $variable->get_id() );
