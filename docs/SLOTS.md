# Slots: your own content in the app

Slots are places in the Collections app where a site or an agency adds its own content, for example its logo, a "made by" link, a support number or a notice for the team.

| Slot | Where |
|---|---|
| `sidebar.top` | Under the site name at the top of the sidebar |
| `sidebar.bottom` | At the bottom of the sidebar, above the person who is signed in |
| `header` | Across the top of every screen, above the content |
| `footer` | At the bottom of every screen, under the content |
| `entry.top` | On the edit page, under the title, above the fields |
| `entry.aside` | On the edit page, in the column beside the form, above the history |
| `entry.actions` | On the edit page, in the bar at the top, before "Page beside the form" and "View page"; pieces sit in a row |
| `collection.top` | On the list of a collection, under the search and filters |
| `review.top` | On "Changes to publish", above the changes |

With the top bar (Appearance → Layout → Menu), the two sidebar places show only in the phone menu.

An empty slot takes no space. The dev site fills three of them (`docker/mu-plugins/fixture-slots.php`).

## Without code, in Appearance

An administrator fills slots from wp-admin › Collections › Appearance, on the **Places in the app** tab, with no PHP or JavaScript. The tab lists every place, says which have content, and opens one to edit:

- **Made by card**: a name, a line under it, a link and a logo. They make a card at the bottom of the sidebar (`sidebar.bottom`), before anything code adds there. Without a name there is no card; without a logo the card shows the first letter of the name.
- **The other places** take HTML: `sidebar.top`, `sidebar.bottom`, `header`, `footer`, `collection.top`, `entry.top` and `review.top`. The slots beside the form and in the top bar of the edit page are for add-ons, as they work with the entry.

Both are saved with the rest of Appearance, in the `wpcollections_slot_content` option. The HTML is cleaned on saving and again on showing, as below, and the classes below work in it too. Code can still change or remove it with the `wpcollections_slot` filter.

## From PHP, with HTML

```php
add_action( 'init', function () {
	if ( ! function_exists( 'wpcollections_add_to_slot' ) ) {
		return;
	}
	wpcollections_add_to_slot(
		'sidebar.bottom',
		'<a class="wpc-card" href="https://studio.example">'
		. '<span class="wpc-mark"><img src="https://studio.example/logo.svg" alt=""></span>'
		. '<span><strong class="wpc-title">Studio</strong>Website by our team</span></a>'
	);
	wpcollections_add_to_slot( 'footer', '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>', 5 );
} );
```

- The HTML is cleaned like post content (`wp_kses_post`): links, images, text, classes and simple inline styles stay, while scripts and event handlers are removed. Inline styles lose `rgba()` and `var()`.
- Use the class names below for cards, muted text and lines, not inline colours: they follow the app's theme in light and dark mode.
- The third argument is the priority. Lower comes first, and the default is 10.
- Links and text take the colours of the app, so they work in light and dark mode.
- Call it before the app page is shown, e.g. on `init`. You can check who is signed in first, for example to show a notice only to data managers.

### Class names

| Class | Gives |
|---|---|
| `wpc-card` | A bordered card on the app's surface colour, with its content in a row. Use it on a link for a "made by" card. |
| `wpc-mark` | A 28 px square for a logo or a letter: an `<img>` inside fills it, a letter shows in the app's text colour, inverted. |
| `wpc-title` | Text in the main text colour and semibold, on its own line. Slot text is muted by default. |
| `wpc-muted` | Text in the muted colour, for a line inside a `wpc-title` block. |
| `wpc-line` | A hairline, for an `<hr>` or an empty `<div>` between pieces. |

Links and text without a class take the app's muted text colour. Your own inline colours stay as they are in both modes, so keep them for brand marks that work on light and dark.

The `wpcollections_slot` filter (`$html_pieces, $slot`) changes what goes in a slot. A site can use it to remove what an agency plugin added.

## From JavaScript, with a component

For content that changes or reacts: enqueue a script on `wpcollections_enqueue_scripts`, with `collections-dashboard-react` as a dependency (see [FIELD-UI.md](FIELD-UI.md)) and register a component:

```js
const { React, registerSlot } = window.wpCollections;

registerSlot( 'header', ( { person, canAdminister } ) =>
	canAdminister ? null : React.createElement( 'span', null, `Hi ${ person.name }, the menu changes on Friday.` )
, { priority: 5 } );
```

The component gets `slot`, `siteName`, `person` (`name`, `email`) and `canAdminister`. Return `null` to show nothing.

In the edit page and the list it also gets `collection`, the post type (`null` on an options page). In the `entry.*` slots it gets `entry` too:

| Prop | |
|---|---|
| `entry.kind` | `entry`, or `single` for an options page |
| `entry.id` | The post id, the options page's slug, or `new` before a new entry is saved |
| `entry.title` | The title as it is in the form |
| `entry.state` | `new`, `edited` or `unchanged`, as saved |
| `entry.values` | Every value in the form now by field id, saved or not, so the component follows typing |
| `entry.isDirty` | Whether there are changes that are not saved yet |

```js
const { React, registerSlot } = window.wpCollections;
const h = React.createElement;

// A link to the order in the shop's own system, beside the buttons.
registerSlot( 'entry.actions', ( { collection, entry } ) =>
	'shop_order' === collection && 'new' !== entry.id
		? h( 'a', { href: `https://erp.example/orders/${ entry.id }`, target: '_blank', rel: 'noreferrer' }, 'Open in ERP' )
		: null
);
```

HTML added from PHP shows the same on every entry, so use a component when the content depends on the entry.

## The sign-in page has no slots

The sign-in page is not part of the app, so slots don't show there. Change it without code under Collections › Sign-in page in wp-admin: the layout, background, image, heading and text, and its own CSS (see [THEMES.md](THEMES.md)). It takes the logo and name from Appearance. It posts to wp-login.php, so `authenticate` and `wp_login` filters still run. When it is switched off, wp-login.php has its own `login_head`, `login_message` and `login_footer` hooks.
