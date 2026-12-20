<?php
/**
 * Plugin Name: Fixture: field UI
 * Description: Shows how a site changes the Collections form for chosen fields (see docs/FIELD-UI.md),
 * on the sample WooCommerce products: prices side by side, the SKU in the side column, stock as
 * buttons, and a price control that also shows the price with VAT.
 */

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'wpcollections_customize_field' ) ) {
			return;
		}
		wpcollections_customize_field( array( 'collection' => 'product', 'name' => array( '_regular_price', '_sale_price' ) ), array( 'width' => 'half' ) );
		wpcollections_customize_field( array( 'collection' => 'product', 'name' => '_regular_price' ), array( 'control' => 'price-with-vat' ) );
		wpcollections_customize_field( array( 'collection' => 'product', 'name' => '_sku' ), array( 'placement' => 'aside', 'after' => 'core:post_status' ) );
		wpcollections_customize_field( array( 'collection' => 'product', 'name' => '_manage_stock' ), array( 'control' => 'button_group', 'width' => 'full', 'section' => 'Stock' ) );
		wpcollections_customize_field( array( 'collection' => 'product', 'name' => array( '_stock', '_stock_status' ) ), array( 'section' => 'Stock' ) );
	}
);

add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		wp_register_script( 'fixture-field-ui', false, array(), '1', true );
		wp_enqueue_script( 'fixture-field-ui' );
		wp_add_inline_script(
			'fixture-field-ui',
			<<<'JS'
wpCollections.registerFieldControl( {
	control: 'price-with-vat',
	render: function ( props ) {
		var h = wpCollections.React.createElement;
		var amount = parseFloat( props.value );
		var withVat = isNaN( amount ) ? '' : ( amount * 1.21 ).toFixed( 2 );
		return h( 'div', { style: { display: 'flex', flexDirection: 'column', gap: 6 } },
			h( props.Default, props ),
			h( 'small', { style: { color: 'var(--mui-palette-text-secondary, #666)' } }, withVat ? 'With 21% VAT: ' + props.field.prepend + ' ' + withVat : 'Without VAT' )
		);
	}
} );
JS
		);
	}
);
