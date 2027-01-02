<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class WooCommerceTest extends RestTestCase {

	private int $product;

	public function set_up(): void {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is not installed.' );
		}
		$product = new \WC_Product_Simple();
		$product->set_props(
			array(
				'name'          => 'Enamel mug',
				'status'        => 'publish',
				'sku'           => 'MUG-1',
				'regular_price' => '14.50',
			)
		);
		$this->product = $product->save();
		get_role( 'shop_manager' )->add_cap( Role::ACCESS );
		$this->person( 'shop_manager' );
	}

	public function tear_down(): void {
		get_role( 'shop_manager' )?->remove_cap( Role::ACCESS );
		parent::tear_down();
	}

	private function fields(): array {
		return array_column( $this->call( 'GET', '/items/entry/' . $this->product )->get_data()['fields'], null, 'id' );
	}

	private function save( array $values ): \WP_REST_Response {
		return $this->call( 'PUT', '/items/entry/' . $this->product, array( 'values' => $values ) );
	}

	private function publish(): void {
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->product ) ) ) );
	}

	public function test_products_are_a_collection_with_product_fields(): void {
		$names = array_column( $this->call( 'GET', '/start' )->get_data()['collections'], 'name' );
		$this->assertContains( 'product', $names );

		$fields = $this->fields();
		foreach ( array( 'woo:regular_price', 'woo:sale_price', 'woo:sku', 'woo:manage_stock', 'woo:stock_status', 'woo:gallery' ) as $id ) {
			$this->assertArrayHasKey( $id, $fields );
		}
		$this->assertSame( 'Short description', $fields['core:post_excerpt']['label'] );
		$this->assertSame( array(), array_filter( array_keys( $fields ), static fn( string $id ) => str_starts_with( $id, 'meta:_' ) ), 'WooCommerce meta shows up as loose fields' );

		$values = $this->call( 'GET', '/items/entry/' . $this->product )->get_data()['values'];
		$this->assertSame( '14.50', $values->{'woo:regular_price'} );
		$this->assertSame( 'MUG-1', $values->{'woo:sku'} );
		$this->assertSame( 'no', $values->{'woo:manage_stock'} );
	}

	public function test_prices_use_the_shop_decimals_and_currency_symbol(): void {
		update_option( 'woocommerce_currency', 'USD' );
		update_option( 'woocommerce_price_num_decimals', '2' );
		update_option( 'woocommerce_currency_pos', 'left' );
		$price = $this->fields()['woo:regular_price'];
		$this->assertSame( '$', $price['prepend'] );
		$this->assertTrue( $price['isAffixAttached'] );
		$this->assertSame( 2, $price['decimals'] );
	}

	public function test_a_currency_on_the_right_is_appended(): void {
		update_option( 'woocommerce_currency', 'EUR' );
		update_option( 'woocommerce_price_num_decimals', '0' );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		$price = $this->fields()['woo:sale_price'];
		$this->assertSame( '€', $price['append'] );
		$this->assertArrayNotHasKey( 'prepend', $price );
		$this->assertFalse( $price['isAffixAttached'] );
		$this->assertSame( 0, $price['decimals'] );
	}

	public function test_a_price_change_waits_and_then_reaches_woocommerce(): void {
		$this->assertSame( 200, $this->save( array( 'woo:regular_price' => '20', 'woo:sale_price' => '15' ) )->get_status() );
		$this->assertSame( '14.50', wc_get_product( $this->product )->get_price() );

		$this->publish();

		$product = wc_get_product( $this->product );
		$this->assertSame( '20', $product->get_regular_price() );
		$this->assertSame( '15', $product->get_price(), 'The active price follows the sale price' );
		$this->assertTrue( $product->is_on_sale() );
	}

	public function test_counted_stock_sets_the_stock_status(): void {
		$this->save( array( 'woo:manage_stock' => 'yes', 'woo:stock_quantity' => '0' ) );
		$this->publish();

		$product = wc_get_product( $this->product );
		$this->assertTrue( $product->get_manage_stock() );
		$this->assertSame( 0, $product->get_stock_quantity() );
		$this->assertSame( 'outofstock', $product->get_stock_status() );
	}

	public function test_woocommerce_rules_are_checked_before_saving(): void {
		$response = $this->save( array( 'woo:sale_price' => '30' ) );
		$this->assertSame( 422, $response->get_status() );
		$this->assertArrayHasKey( 'woo:sale_price', $response->get_data()['data']['fields'] );

		$other = new \WC_Product_Simple();
		$other->set_props( array( 'name' => 'Other', 'status' => 'publish', 'sku' => 'TAKEN' ) );
		$other->save();
		$response = $this->save( array( 'woo:sku' => 'TAKEN' ) );
		$this->assertSame( 422, $response->get_status() );
		$this->assertArrayHasKey( 'woo:sku', $response->get_data()['data']['fields'] );
	}

	public function test_variable_products_keep_their_prices_in_woocommerce(): void {
		$variable = new \WC_Product_Variable();
		$variable->set_props( array( 'name' => 'Mug with a name', 'status' => 'publish' ) );
		$this->product = $variable->save();

		$fields = $this->fields();
		$this->assertFalse( $fields['woo:regular_price']['supported'] );
		$this->assertNotEmpty( $fields['woo:regular_price']['notice'] );
		$this->assertTrue( $fields['woo:sku']['supported'] );
	}

	public function test_variations_orders_and_coupons_are_not_collections(): void {
		$this->person( 'administrator' );
		$names = array_column( $this->call( 'GET', '/setup' )->get_data()['collections'] ?? array(), 'name' );
		foreach ( array( 'product_variation', 'shop_order', 'shop_coupon' ) as $post_type ) {
			$this->assertNotContains( $post_type, $names );
		}
	}
}
