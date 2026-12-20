# Slots: your own content in the app

Slots are places in the Collections app where a site or an agency adds its own content, for example its logo, a "made by" link, a support number or a notice for the team.

| Slot | Where |
|---|---|
| `sidebar.top` | Under the site name at the top of the sidebar |
| `sidebar.bottom` | At the bottom of the sidebar, above the person who is signed in |
| `header` | Across the top of every screen, above the content |
| `footer` | At the bottom of every screen, under the content |

An empty slot takes no space. The dev site fills three of them (`docker/mu-plugins/fixture-slots.php`).

## From PHP, with HTML

```php
add_action( 'init', function () {
	if ( ! function_exists( 'wpcollections_add_to_slot' ) ) {
		return;
	}
	wpcollections_add_to_slot(
		'sidebar.bottom',
		'<a href="https://studio.example"><img src="https://studio.example/logo.svg" alt="" width="24"> Website by Studio</a>'
	);
	wpcollections_add_to_slot( 'footer', '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>', 5 );
} );
```

- The HTML is cleaned like post content (`wp_kses_post`): links, images, text and simple inline styles stay, while scripts and event handlers are removed. Colours in inline styles must be hex or names, because `rgba()` is removed.
- The third argument is the priority. Lower comes first, and the default is 10.
- Links and text take the colours of the app, so they work in light and dark mode.
- Call it before the app page is shown, e.g. on `init`. You can check who is signed in first, for example to show a notice only to data managers.

The `wpcollections_slot` filter (`$html_pieces, $slot`) changes what goes in a slot. A site can use it to remove what an agency plugin added.

## From JavaScript, with a component

For content that changes or reacts: enqueue a script on `wpcollections_enqueue_scripts` (see [FIELD-UI.md](FIELD-UI.md)) and register a component:

```js
const { React, registerSlot } = window.wpCollections;

registerSlot( 'header', ( { person, canAdminister } ) =>
	canAdminister ? null : React.createElement( 'span', null, `Hi ${ person.name }, the menu changes on Friday.` )
, { priority: 5 } );
```

The component gets `slot`, `siteName`, `person` (`name`, `email`) and `canAdminister`. Return `null` to show nothing.

## Not yet

- The sign-in page. Signing in moves to wp-login.php (#7), which has its own `login_head`, `login_message` and `login_footer` hooks.
- A setting in Setup for an agency name and logo, without code. Ask if you want it: it would fill `sidebar.bottom` through this same API.
