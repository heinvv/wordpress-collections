# Changing the form for chosen fields

A site, theme or add-on can change how chosen fields look and work in the Collections form. It picks the fields by collection, name, type, source or id. There are two levels:

1. **PHP, no build step:** label, help text, width, place, heading, order, a different built-in control, read-only or hidden.
2. **JavaScript:** your own React control for a field, which can wrap the built-in one.

The dev site shows both on the sample products (`docker/mu-plugins/fixture-field-ui.php`).

## 1. In PHP: `wpcollections_customize_field()`

```php
add_action( 'init', function () {
	if ( ! function_exists( 'wpcollections_customize_field' ) ) {
		return;
	}

	// Regular and sale price side by side.
	wpcollections_customize_field(
		array( 'collection' => 'product', 'name' => array( '_regular_price', '_sale_price' ) ),
		array( 'width' => 'half' )
	);

	// The SKU in the column beside the form, under "On the website".
	wpcollections_customize_field(
		array( 'collection' => 'product', 'name' => '_sku' ),
		array( 'placement' => 'aside', 'after' => 'core:post_status' )
	);

	// Every field whose name starts with erp_ is read-only.
	wpcollections_customize_field(
		array( 'name' => 'erp_*' ),
		array( 'read_only' => 'This comes from the ERP. Change it there.' )
	);
} );
```

**Match:** every key you give must fit. A key takes one value or a list.

| Key | Fits | Example |
|---|---|---|
| `collection` | The post type | `'product'` |
| `name` | The meta key, ACF field name, taxonomy or `post_title` / `post_content` / `post_excerpt`; `*` is a wildcard | `'_sale_price'`, `'erp_*'` |
| `type` | The field type: `text`, `number`, `select`, `image`, `wysiwyg`, `terms`, … | `'number'` |
| `source` | `wordpress`, `taxonomy`, `acf`, `metabox`, `pods`, `meta`, `woocommerce`, `yoast`, `rankmath`, `aioseo`, or the source of an add-on | `'acf'` |
| `id` | The field id as the app knows it; `*` is a wildcard | `'woo:sku'`, `'acf:field_123'` |

**Changes:**

| Key | Value |
|---|---|
| `label`, `instructions` | Text |
| `width` | `full`, `half`, `third`, or `auto` (the default: small fields a third, large ones full). It wins over a width from Setup or from ACF. A wysiwyg, group, repeater or flexible content field always takes a whole row. On a narrow screen fields grow by themselves |
| `placement` | `main`, or `aside` for the column beside the form |
| `section` | A heading; fields with the same heading are grouped under it. It wins over a heading from Setup or ACF |
| `before`, `after` | The id of a field to move next to |
| `control` | A built-in type to show it as (`button_group`, `radio`, `textarea`, `text`, …), or the name of a control registered in JavaScript |
| `read_only` | A reason. The field shows the reason and can only be changed in WordPress |
| `hidden` | `true` takes the field out of the app: it is not shown and not saved. The title and "On the website" cannot be hidden |

Rules apply in the order they were added, so a later rule wins. Call the function on `init` or earlier. They run on `wpcollections_fields` at priority 20, after integrations such as WooCommerce (10): to see the customized fields in your own filter, hook in later than 20.

What a data manager sees can also be chosen by an administrator in Setup, per field and per collection. Those choices decide whether a field is in the form or list at all, and set its order, column and label. The rules here decide how it looks when it is; their `before`, `after` and `placement` come after the order from Setup, so they win.

## 2. In JavaScript: `wpCollections.registerFieldControl()`

Enqueue a script on the `wpcollections_enqueue_scripts` action. It runs on the app page, before the app. Give `collections-dashboard-react` as a dependency, so that React is there.

```php
add_action( 'wpcollections_enqueue_scripts', function () {
	wp_enqueue_script( 'my-shop-fields', plugins_url( 'fields.js', __FILE__ ), array( 'collections-dashboard-react' ), '1.0', true );
} );
```

```js
// fields.js
const { React, registerFieldControl } = window.wpCollections;
const h = React.createElement;

registerFieldControl( {
	// Every number field in products whose name ends in _price…
	match: { collection: 'product', type: 'number', name: '*_price' },
	// …keeps the built-in input and gets the price with VAT under it.
	render: ( props ) => {
		const amount = parseFloat( props.value );
		return h( 'div', null,
			h( props.Default, props ),
			h( 'small', null, isNaN( amount ) ? '' : `With VAT: ${ ( amount * 1.21 ).toFixed( 2 ) }` )
		);
	},
} );
```

Instead of `match`, a registration can have a `control` name. It then applies to the fields that ask for it in PHP with `'control' => 'price-with-vat'`. That keeps the choice of fields in PHP and the look in JavaScript.

The render component gets:

| Prop | |
|---|---|
| `field` | The field: `id`, `name`, `type`, `label`, `choices`, `prepend`, … |
| `value`, `onChange(value)` | The value in the form, and how to change it. Use the same shape as the built-in control: a string for text and numbers, an id for an image, an array of ids for a gallery |
| `controlId` | Put it on your input, so the label points to it |
| `hasProblem` | True when saving found a problem with this field |
| `Default` | The built-in control. Render `h( props.Default, props )` to keep it |
| `collection`, `values` | The collection, and every value of the entry by field id, for controls that depend on other fields |

When several registrations fit, the one with the highest `priority` wins (default 10). Among equal ones, the last registered wins.

### A field type of its own: `registerFieldType()`

`registerFieldControl()` changes chosen fields. `registerFieldType()` says how every field of a type looks, as the app does for its own types: the control in the form, and the text in the list, the review and block previews.

```js
const { React, registerFieldType } = window.wpCollections;
const h = React.createElement;

registerFieldType( 'stars', {
	control: ( { value, onChange, controlId } ) =>
		h( 'input', { id: controlId, type: 'range', min: 1, max: 5, value: value ?? 1, onChange: ( event ) => onChange( event.target.value ) } ),
	format: ( value ) => '★'.repeat( Number( value ) ),
} );
```

- The server needs a type with the same name, or the field stays read-only (see "Field types" in [COLLECTIONS.md](COLLECTIONS.md)).
- A registration for a built-in type, such as `'number'`, replaces how all fields of that type look. Give only `control` or only `format` to keep the other.
- The control becomes the `Default` that `registerFieldControl()` hands to its render component. Other fields can ask for it with `'control' => 'stars'` in PHP.
- A type with no control shows as a text input.

### Use the app's React

There is one copy of React on the page, for the app and every add-on. Do not use `wp.element` or bundle a React of your own: a second copy cannot render inside the app. WordPress has its own React for its own screens, often an older version; it does not matter here.

| Import | On the page |
|---|---|
| `react` | `wpCollections.React` |
| `react/jsx-runtime` | `wpCollections.ReactJSXRuntime` |
| `react-dom` | `wpCollections.ReactDOM` (for `createPortal`; not for `createRoot`) |

**With JSX and a bundler**, start from [`examples/react-addon`](../examples/react-addon): a small add-on with JSX and hooks, and a ready-made setup for both Vite and webpack. It maps the three imports above, so you write `import { useState } from 'react'` as usual and the built file stays small.

Values still go through the server's checks when they are saved, so a control cannot store something the field does not accept.
