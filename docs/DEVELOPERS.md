# Developer guide

Collections can be extended from a plugin, a theme or a must-use plugin, without changing Collections itself. This page is the place to start: what you can extend, a whole add-on to copy, a snippet for each common task, and a reference of every hook.

The plugin's own features use the same API. Its field types, field sources and media folder plugins are registered the way an add-on registers its own.

## What you can extend

| You want to… | Use | More |
|---|---|---|
| Show fields from somewhere else (a plugin, a table, an API) | A field source: `wpcollections_register_field_sources` | [COLLECTIONS.md](COLLECTIONS.md#field-sources) |
| Make a new kind of field editable, or change a built-in one | A field type in PHP (`wpcollections_register_field_types`) and in JavaScript (`registerFieldType`) | [COLLECTIONS.md](COLLECTIONS.md#field-types), [FIELD-UI.md](FIELD-UI.md#a-field-type-of-its-own-registerfieldtype) |
| Change the label, width, place or control of chosen fields | `wpcollections_customize_field()` | [FIELD-UI.md](FIELD-UI.md) |
| Give chosen fields your own React control | `registerFieldControl()` | [FIELD-UI.md](FIELD-UI.md#2-in-javascript-wpcollectionsregisterfieldcontrol) |
| Check several fields together before saving | `wpcollections_entry_problems` | [Recipes](#check-several-fields-together) |
| Allow or refuse an action on one entry | `wpcollections_can` | [Recipes](#allow-or-refuse-an-action) |
| Run code after something was published | `wpcollections_published` | [Recipes](#run-code-after-publishing) |
| Stop a publish, for example until it is approved | `wpcollections_before_publish` | [Recipes](#stop-a-publish) |
| React in the browser to saving, publishing and discarding | `wpCollections.on()` | [Recipes](#handlers-in-the-browser) |
| Check values in the browser before saving | `wpCollections.registerCheck()` | [Recipes](#check-in-the-browser) |
| Add your logo, a notice or a link to the app | Slots: `wpcollections_add_to_slot()`, `registerSlot()` | [SLOTS.md](SLOTS.md) |
| Set the look for a site | `wpcollections_theme`, `wpcollections_custom_css` | [THEMES.md](THEMES.md#in-code) |
| Support another media folder plugin | `wpcollections_media_folder_sources` | [Recipes](#media-folders-from-another-plugin) |
| Let AI assistants and automations manage content | WordPress abilities | [ABILITIES.md](ABILITIES.md) |

To see all of them working together, activate [`examples/showcase`](../examples/showcase): an Events collection that uses every hook and function on this page except `wpcollections_hide_admin_notices`, one file per topic.

## Your first add-on: a star rating field

[`examples/star-rating`](../examples/star-rating) is a whole add-on in two files, with no build step: a "Rating" field of 1 to 5 stars on posts. Copy the folder to `wp-content/plugins/`, activate it, and open a post in Collections.

It has three parts, and most add-ons need one or two of them.

### 1. Where the field comes from: a field source

A field source finds the fields of a collection, reads their values, and writes them when a change is published.

```php
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSource;

final class Star_Rating_Source implements FieldSource {
	public function name(): string {
		return 'star-rating';
	}

	// The name of the source on the Setup page.
	public function label(): string {
		return 'Star rating';
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( 'post' !== $post_type ) {
			return array();
		}
		// Id, source, type, label, name, and anything else a field has.
		return array( Field::describe( 'star-rating:rating', 'star-rating', 'stars', 'Rating', 'rating', array( 'instructions' => 'From 1 to 5 stars.' ) ) );
	}

	public function read( array $field, int|string $object_id ): mixed {
		return get_post_meta( (int) $object_id, 'rating', true );
	}

	// Only called when a change is published, never on save.
	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( null === $value || '' === $value ) {
			delete_post_meta( (int) $object_id, 'rating' );
			return;
		}
		update_post_meta( (int) $object_id, 'rating', (int) $value );
	}
}

add_action( 'wpcollections_register_field_sources', static fn( $sources ) => $sources->add( new Star_Rating_Source() ) );
```

`fields()` gets `$post_id` 0 for the collection as a whole, or the id of one entry, for sources whose fields differ per entry. `read()` returns the value as it is stored; the field type shapes it for the form. `write()` gets a value that was cleaned and checked. A source with the same `name()` as an earlier one replaces it, and its fields carry that name as their `source`.

A field that is simply a meta key does not need a source: the loose meta source shows meta keys already. Write a source when the value lives somewhere else, or to give the field a type of its own, as here.

### 2. What a safe value is: a field type in PHP

The type `stars` is new, so the server is told what a value of it may be. Without a type, a field shows as text.

```php
use CollectionsDashboard\FieldTypes\BasicType;

final class Star_Rating_Type extends BasicType {
	public function names(): array {
		return array( 'stars' );
	}

	// Gets what the browser sent; only called for a value that is not empty.
	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return is_numeric( $value ) ? max( 1, min( 5, (int) $value ) ) : null;
	}
}

add_action( 'wpcollections_register_field_types', static fn( $types ) => $types->add( new Star_Rating_Type() ) );
```

`BasicType` has a default for every other method: how the app gets the value, the value of an empty field, which ids it refers to. The table in [COLLECTIONS.md](COLLECTIONS.md#field-types) lists them. A type for a name that is taken, such as `number`, replaces the built-in one; a type for an ACF field type from another plugin makes those fields editable.

The classes come from Collections, so the example defines them on `plugins_loaded`, after Collections has loaded, and only when `FieldSource` exists.

### 3. How it looks: a field type in JavaScript

```php
// The app page has its own template: use this action, not wp_enqueue_scripts.
add_action( 'wpcollections_enqueue_scripts', static function (): void {
	wp_enqueue_script( 'collections-star-rating', plugins_url( 'stars.js', __FILE__ ), array( 'collections-dashboard-react' ), '1.0.0', true );
} );
```

```js
// stars.js
( function () {
	const { React, registerFieldType } = window.wpCollections;
	const h = React.createElement;
	// A stored value can be anything, such as -1 typed in wp-admin: keep it to 0–5.
	const starsKeptBetweenZeroAndFive = ( value ) => Math.max( 0, Math.min( 5, Math.trunc( Number( value ) ) || 0 ) );

	const Stars = ( { value, onChange, controlId, field } ) => {
		const current = starsKeptBetweenZeroAndFive( value );
		return h( 'div', { id: controlId, role: 'radiogroup', 'aria-label': field.label },
			[ 1, 2, 3, 4, 5 ].map( ( star ) =>
				h( 'button', {
					key: star,
					type: 'button',
					role: 'radio',
					'aria-checked': star === current,
					'aria-label': `${ star } of 5`,
					onClick: () => onChange( star === current ? '' : String( star ) ),
				}, '★' )
			)
		);
	};

	registerFieldType( 'stars', {
		control: Stars,                                   // in the form
		format: ( value ) => '★'.repeat( starsKeptBetweenZeroAndFive( value ) ),  // in the list, the review and previews
	} );
} )();
```

- The `collections-dashboard-react` dependency puts React on the page first. Use `window.wpCollections.React`, never `wp.element` or a React of your own: a second copy cannot render inside the app.
- The script runs before the app starts, so registrations are in place before anything shows.
- Values still go through the PHP type's `clean()` when they are saved, so a control cannot store something the type does not accept.
- For JSX and a bundler, start from [`examples/react-addon`](../examples/react-addon), with a setup for Vite and webpack that maps `react` to the app's copy.

## Recipes

Each snippet works on its own in a plugin or in a theme's `functions.php`.

### Choose the collections

```php
// Leave a post type out of Collections altogether.
add_filter( 'wpcollections_post_types', function ( array $post_types ): array {
	unset( $post_types['event'] );
	return $post_types;
} );

// Have a post type on before an administrator saves Setup the first time.
add_filter( 'wpcollections_enabled_by_default', function ( bool $on, WP_Post_Type $post_type ): bool {
	return 'ticket' === $post_type->name ? true : $on;
}, 10, 2 );
```

### Change fields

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
	// Fields filled by an import can only be changed at the source.
	wpcollections_customize_field(
		array( 'name' => 'erp_*' ),
		array( 'read_only' => 'This comes from the ERP. Change it there.' )
	);
} );
```

Every key and change is in [FIELD-UI.md](FIELD-UI.md). To decide per entry, use the filter:

```php
// Archived events can no longer be changed in Collections.
add_filter( 'wpcollections_read_only_reason', function ( string $reason, array $field, $object_id ): string {
	if ( 'event' === get_post_type( (int) $object_id ) && get_post_meta( (int) $object_id, 'archived', true ) ) {
		return 'This event is archived.';
	}
	return $reason;
}, 10, 3 );
```

### Registered post meta

Keys registered with `register_post_meta()` show with their label, description, default and REST schema `enum`. A key that is not `single`, of strings or numbers, is a list of values. Whoever may change a key is decided as in WordPress: `edit_post_meta`, which runs the key's `auth_callback`. Data managers cannot edit posts in WordPress, so for them only an `auth_callback` of your own is asked.

An array of integers can hold anything, so it stays read-only until you say which entries the ids point to:

```php
register_post_meta( 'post', 'related_ids', array(
	'type'         => 'array',
	'single'       => true,
	'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ),
) );
// Collections shows it as a list of posts to pick from.
add_filter( 'wpcollections_meta_relation', function ( array $post_types, string $meta_key ): array {
	return 'related_ids' === $meta_key ? array( 'post' ) : $post_types;
}, 10, 2 );
```

### Check several fields together

Single fields are checked by their type and settings. For a rule about more than one field, add a message by field id; it shows under that field and nothing is saved.

```php
add_filter( 'wpcollections_entry_problems', function ( array $problems, array $fields, array $values ): array {
	$regular = (float) ( $values['woo:regular_price'] ?? 0 );
	$sale    = $values['woo:sale_price'] ?? '';
	if ( '' !== $sale && $regular > 0 && (float) $sale >= $regular ) {
		$problems['woo:sale_price'] = 'The sale price must be lower than the regular price.';
	}
	return $problems;
}, 10, 3 );
```

`$values` holds the values by field key as they would be after saving; for most fields the key is the field id. The filter also gets `$kind` (`entry` or `single`) and the post id or options page.

The same check runs again when the change is published, since the entry can change in between.

### Check in the browser

For an answer while the person is still on the page, without asking the server, register a check in JavaScript. It runs before every save and publish; return messages by field id to stop it.

```js
window.wpCollections.registerCheck( ( values, { collection } ) => {
	if ( 'event' === collection && values[ 'acf:field_end' ] && values[ 'acf:field_end' ] < values[ 'acf:field_start' ] ) {
		return { 'acf:field_end': 'The event cannot end before it starts.' };
	}
} );
```

The check gets every value in the form by field id, and `kind`, `id`, `collection` and `isNew`. It returns a function that takes the check out again. When several checks give a message for the same field, the first one shows; a check that throws is skipped. A browser check is for convenience: keep the rule in `wpcollections_entry_problems` too, because the server decides.

### Allow or refuse an action

```php
// Only administrators may remove the home page, from Collections too.
add_filter( 'wpcollections_can', function ( bool $allowed, string $action, string $kind, string $id ): bool {
	if ( 'remove' === $action && 'entry' === $kind && (int) $id === (int) get_option( 'page_on_front' ) ) {
		return current_user_can( 'manage_options' );
	}
	return $allowed;
}, 10, 4 );
```

The actions are `read`, `edit`, `publish` and `remove`. The answer counts everywhere: in the app, the REST API and the abilities. It narrows or widens what the person's WordPress role allows for that one entry; it does not open collections that are off.

### Run code after publishing

Changes in Collections wait until they are published, so `save_post` is not the moment to rebuild a cache. This action is:

```php
add_action( 'wpcollections_published', function ( string $kind, $object_id ): void {
	if ( 'entry' === $kind ) {
		clean_post_cache( (int) $object_id );
		wp_remote_post( 'https://build.example/hooks/rebuild', array( 'blocking' => false ) );
	}
}, 10, 2 );
```

`$kind` is `entry` (`$object_id` is the post id) or `single` (an options page). It also fires when a contributor's new entry was sent for review.

`wpcollections_saved` and `wpcollections_discarded` fire after a change was saved or thrown away, for example to tell someone a change waits for them:

```php
add_action( 'wpcollections_saved', function ( string $kind, $object_id, array $values ): void {
	if ( 'entry' === $kind && ! current_user_can( 'publish_post', (int) $object_id ) ) {
		wp_mail( get_option( 'admin_email' ), 'A change waits for you', get_the_title( (int) $object_id ) );
	}
}, 10, 3 );
```

### Stop a publish

Return a `WP_Error` to keep a change from going live. The person sees its message, and the change keeps waiting. This works for publishing from the app, the review page and the abilities.

```php
// Nothing goes live on Friday afternoon, except for administrators.
add_filter( 'wpcollections_before_publish', function ( ?WP_Error $error, string $kind, $object_id, array $values ): ?WP_Error {
	if ( 'Fri' === wp_date( 'D' ) && (int) wp_date( 'G' ) >= 15 && ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'weekend', 'Changes go live again on Monday.' );
	}
	return $error;
}, 10, 4 );
```

`$values` are the new values by field id, so a rule can look at what changes, for example only a price.

### Handlers in the browser

`wpCollections.on()` calls a function after something happened in the app, for analytics, a message or clearing a cache of your own. It returns a function that stops listening.

```js
const { on } = window.wpCollections;

on( 'published', ( { kind, id, status } ) => {
	window.dataLayer?.push( { event: 'collections_publish', kind, id, status } );
} );

on( 'saved', ( { collection, values } ) => {
	if ( 'product' === collection && values[ 'woo:stock_quantity' ] === '0' ) {
		console.info( 'Saved a product without stock.' );
	}
} );
```

| Event | Gets |
|---|---|
| `saved` | `kind`, `id`, `collection`, `values` (all values as they will be after publishing). The entry page saves by itself after each pause in typing, so this fires more often than people click Save |
| `created` | `kind`, `id`, `collection`, `values`, after a new entry was saved the first time (`saved` follows) |
| `published` | `kind`, `id`, `status` (`published`, or `sent` when it went for review), once per entry |
| `discarded` | `kind`, `id` |
| `removed` | `kind`, `id`, after an entry went to the trash |

A handler that throws an error is reported in the console and does not stop the app. For work that must happen, use the PHP actions: they also run for changes made through the abilities.

### Your content in the app

```php
add_action( 'init', function () {
	if ( function_exists( 'wpcollections_add_to_slot' ) ) {
		wpcollections_add_to_slot( 'footer', '<p>Questions? Mail <a href="mailto:help@studio.example">help@studio.example</a>.</p>' );
	}
} );
```

There are slots in the sidebar, the header and footer, the edit page (above the form, in the side column and beside the buttons), the list and the review page. A component in an edit page slot gets the entry and its values as they are in the form:

```js
const { React, registerSlot } = window.wpCollections;

// A word count in the side column of every post.
registerSlot( 'entry.aside', ( { collection, entry } ) =>
	'post' === collection
		? React.createElement( 'p', null, `${ String( entry.values[ 'core:post_content' ] ?? '' ).replace( /<[^>]*>/g, ' ' ).split( /\s+/ ).filter( Boolean ).length } words` )
		: null
);
```

Every slot, the class names that follow light and dark mode, and the props are in [SLOTS.md](SLOTS.md).

### The look

```php
add_filter( 'wpcollections_theme', function ( array $theme ): array {
	$theme['preset']                     = 'slate';
	$theme['colors']['light']['primary'] = '#0e7490';
	return $theme;
} );

add_filter( 'wpcollections_custom_css', fn( string $css ): string => $css . '[data-collection="product"] [data-field="_sku"] input { font-family: monospace; }' );
```

The theme keys, CSS variables, the selectors of the edit page and the entry the Appearance preview opens are in [THEMES.md](THEMES.md).

### Files that are in use

Collections does not remove a file that is in use. Tell it about places only your plugin knows:

```php
add_filter( 'wpcollections_media_usage', function ( array $used, int $attachment_id ): array {
	foreach ( my_slider_ids_using( $attachment_id ) as $slider_id ) {
		$used[] = array( 'kind' => 'entry', 'id' => (int) $slider_id, 'title' => get_the_title( $slider_id ), 'collection' => 'slider' );
	}
	return $used;
}, 10, 2 );
```

### Media folders from another plugin

FileBird, Real Media Library, HappyFiles and plugins that keep folders in a taxonomy work already. FileBird and Real Media Library move files with their own code, so their counts and hooks stay right, and FileBird shows only the folders it would show the person: the shared ones, or their own when each person has their own folders. For another plugin, implement `FolderSource`:

```php
use CollectionsDashboard\MediaFolders\FolderSource;

final class My_Folders implements FolderSource {
	public function is_active(): bool {
		return defined( 'MY_FOLDERS_VERSION' );
	}

	// Parents before their children.
	public function folders(): array {
		return array_map(
			static fn( $row ) => array( 'id' => (int) $row->id, 'name' => $row->name, 'parent' => (int) $row->parent ),
			my_folders_all()
		);
	}

	// Added to the attachment query to show one folder and its subfolders.
	public function query_args( int $folder ): array {
		return array( 'post__in' => my_folders_files_in( $folder, true ) ?: array( 0 ) );
	}

	public function move( array $attachment_ids, int $folder ): void {
		my_folders_move( $attachment_ids, $folder );
	}
}

add_filter( 'wpcollections_media_folder_sources', function ( array $sources ): array {
	array_unshift( $sources, new My_Folders() );
	return $sources;
} );
```

`move()` puts files in one folder and takes them out of any other; folder `0` takes them out of every folder.

The first active source is used. The built-in ones are in [`includes/MediaFolders/`](../includes/MediaFolders).

### Abilities, sign-in and translations

```php
// Assistants may save changes, but only people publish them.
add_filter( 'wpcollections_ability', fn( ?array $args, string $name ) => 'collections-dashboard/publish-changes' === $name ? null : $args, 10, 2 );

// People sign in on wp-login.php, whatever is chosen on the Appearance page.
add_filter( 'wpcollections_sign_in_page', '__return_false' );

// Ship the app's translations with your own plugin.
add_filter( 'wpcollections_translation_directories', function ( array $directories ): array {
	$directories[] = __DIR__ . '/languages';
	return $directories;
} );
```

## Reference

### PHP hooks

| Hook | Arguments | Use | Since |
|---|---|---|---|
| Action `wpcollections_register_field_sources` | `$sources` | `$sources->add( FieldSource )`: fields from somewhere of your own | 0.1.0 |
| Action `wpcollections_register_field_types` | `$types` | `$types->add( FieldType )`: a new field type, or a new way for a built-in one | 0.1.0 |
| Filter `wpcollections_post_types` | `$post_types` | Add or remove post types before anything else | 0.1.0 |
| Filter `wpcollections_enabled_by_default` | `$on, $post_type` | Whether a collection is on before an administrator saves Setup | 0.1.0 |
| Filter `wpcollections_menu` | `$groups, $collections` | The menu groups of your own (`label`, `collections`) that come before Collections in the sidebar; `$collections` are the names of all collections. A collection a person may not open is left out of the menu anyway | 0.1.0 |
| Filter `wpcollections_fields` | `$fields, $post_type, $post_id` | Add, remove or rename fields from any source | 0.1.0 |
| Filter `wpcollections_read_value` | `$value, $field, $object_id` | The value of a field added with `wpcollections_fields` and a `source` of its own | 0.1.0 |
| Action `wpcollections_write_value` | `$field, $object_id, $value` | Store the value of such a field when it is published | 0.1.0 |
| Filter `wpcollections_read_only_reason` | `$reason, $field, $object_id` | A reason to make a field read-only for one entry | 0.1.0 |
| Filter `wpcollections_meta_relation` | `$post_types, $meta_key, $post_type, $arguments` | The post types a registered array of integers points to, so it can be changed as a list of entries | 0.1.0 |
| Filter `wpcollections_entry_problems` | `$problems, $fields, $values, $kind, $object_id` | Checks that look at several fields; messages by field id | 0.1.0 |
| Filter `wpcollections_can` | `$allowed, $action, $kind, $id` | Allow or refuse `read`, `edit`, `publish` or `remove` for one entry or options page | 0.1.0 |
| Action `wpcollections_saved` | `$kind, $object_id, $values` | After a change was saved; it waits | 0.1.0 |
| Filter `wpcollections_before_publish` | `$error, $kind, $object_id, $values` | Return a `WP_Error` to stop a change from going live | 0.1.0 |
| Action `wpcollections_published` | `$kind, $object_id` | After a change went live, or was sent for review | 0.1.0 |
| Action `wpcollections_discarded` | `$kind, $object_id, $was_new` | After waiting changes were thrown away | 0.1.0 |
| Filter `wpcollections_media_usage` | `$used, $attachment_id` | Places that use a file (`kind`, `id`, `title`, `collection`) | 0.1.0 |
| Filter `wpcollections_media_folder_sources` | `$sources` | Media folders from another plugin (`FolderSource`) | 0.1.0 |
| Action `wpcollections_enqueue_scripts` | | Enqueue scripts and styles on the app page | 0.1.0 |
| Filter `wpcollections_slot` | `$html_pieces, $slot` | Change or remove the HTML in a slot | 0.1.0 |
| Filter `wpcollections_theme` | `$theme` | The theme, whatever is saved | 0.1.0 |
| Filter `wpcollections_custom_css` | `$css` | CSS printed after the app's styles | 0.1.0 |
| Filter `wpcollections_appearance_preview_entry` | `$post_id` (0) | The entry the Appearance preview opens; 0 keeps the newest | 0.1.0 |
| Filter `wpcollections_hide_admin_notices` | `$hide` (true) | Whether the Collections pages in wp-admin leave out the notices of WordPress and other plugins | 0.1.0 |
| Filter `wpcollections_sign_in_page` | `$enabled` | Use the sign-in page of Collections or wp-login.php | 0.1.0 |
| Filter `wpcollections_ability` | `$arguments, $name` | Change an ability, or leave it out by returning `null` | 0.1.0 |
| Filter `wpcollections_translation_directories` | `$directories, $locale` | Folders with the app's translations | 0.1.0 |

Since is the version a hook first came in. The code has no comments (see CLAUDE.md), so this table is the documentation of each hook. A test (`tests/Unit/HooksDocumentedTest.php`) checks that every hook in this table is in the code, that every hook in the code is in this table, and that each one says since when.

### PHP functions and classes

| Name | Use |
|---|---|
| `wpcollections_customize_field( $match, $changes )` | Change chosen fields; call on `init` ([FIELD-UI.md](FIELD-UI.md)) |
| `wpcollections_add_to_slot( $slot, $html, $priority = 10 )` | HTML in a slot ([SLOTS.md](SLOTS.md)) |
| `CollectionsDashboard\Sources\FieldSource` | Interface for a field source: `name`, `label`, `fields`, `read`, `write` |
| `CollectionsDashboard\Sources\Field::describe()` | Makes a field array with every key set |
| `CollectionsDashboard\FieldTypes\BasicType` | Base class for a field type; implements `FieldType` |
| `CollectionsDashboard\MediaFolders\FolderSource` | Interface for a media folder plugin: `is_active`, `folders`, `query_args`, `move` |

Check that a function or class exists before you use it, so your plugin keeps working while Collections is off.

### JavaScript: `window.wpCollections`

Available to scripts enqueued on `wpcollections_enqueue_scripts` with the `collections-dashboard-react` dependency.

| Name | Use |
|---|---|
| `React`, `ReactJSXRuntime`, `ReactDOM` | The app's React, for `react`, `react/jsx-runtime` and `react-dom` |
| `registerFieldType( type, { control, format } )` | How every field of a type looks |
| `registerFieldControl( { match \| control, render, priority } )` | A control for chosen fields, which can wrap the built-in one |
| `registerSlot( slot, Component, { priority } )` | A component in a slot ([SLOTS.md](SLOTS.md)) |
| `registerCheck( check )` | A check before saving; returns a function that removes it |
| `on( event, handler )` | A handler after `saved`, `created`, `published`, `discarded` or `removed`; returns a function that stops it |

The props each component gets are in [FIELD-UI.md](FIELD-UI.md) and [SLOTS.md](SLOTS.md). The TypeScript types are in [`src/extensions.ts`](../src/extensions.ts).

### REST API and abilities

The app talks to the REST namespace `collections-dashboard/v1`. Those routes are made for the app and may change between versions. For your own code, use the [abilities](ABILITIES.md): they are documented, checked the same way, and stay stable.

## Good to know

- **Nothing goes live on save.** A saved change waits until someone publishes it. Field sources write, and `wpcollections_published` fires, only then.
- **The server decides.** Every value goes through the field type's `clean()` and the checks, and every action through the person's capabilities and `wpcollections_can`, whatever a JavaScript control does.
- **Unknown stays safe.** A field type nobody registered shows as text in the form; an ACF field without a type is read-only and its value is kept as it is.
- **The dev site has examples.** `docker/mu-plugins/fixture-field-ui.php` and `fixture-slots.php` use the field and slot APIs on the sample content (see the README for the local site).
