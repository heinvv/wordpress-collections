# Which post types become collections

Every post type with an admin screen (`show_ui`) becomes a collection by itself. Setup decides which of them data managers see.

## § Setup

Setup lists every collection, the ones that are off included, with the fields of each. An administrator turns collections on or off and picks the fields for the form and the list. Dragging the rows, or their arrow buttons, sets the order of the form and which fields go in the side column; a label replaces a field's name for data managers. Fields that are new later go to the end. Rules in code (`before`, `after` and `placement` in [FIELD-UI.md](FIELD-UI.md)) still win over the order from Setup; a label from Setup wins over a label from code.

![Setup: the address, and a table of fields with checkboxes for form and list](../.wordpress-org/screenshot-5.png)

*Setup, in the WordPress dashboard under Collections → Setup. Administrators also find it under Administrator in the app's sidebar.*

## On or off by default

| Post type | Default | Examples |
| --- | --- | --- |
| Has pages on the website (`is_post_type_viewable()`) | On | Posts, pages, books, events, team members |
| No pages on the website | Off, listed in Setup | Orders, form entries, logs, internal plugin data |
| No admin screen, or on the ignore list | Not listed | Revisions, menus, templates, ACF, Pods and Elementor internals, WooCommerce variations, orders and coupons, media |

Once an admin saves a collection in Setup, that choice wins over the default.

**Why this split.** The plugin finds content by itself, so most sites need no setup (see [IDENTITY.md](IDENTITY.md)). But post types without website pages are usually a plugin's own records, and editing those outside the plugin can break it. Other plugins draw the same line: SEO plugins such as Yoast SEO and Rank Math turn on public post types only, and translation plugins such as Polylang and WPML leave everything off until chosen.

## The form

The form follows what a post type supports: title, editor (content), excerpt and thumbnail (featured image). Every taxonomy with an admin screen becomes a terms field, and ACF field groups, Meta Box and Pods fields and registered meta are added as for posts.

ACF field groups follow their location rules, as in the WordPress editor. A group that only applies to some categories or terms shows as soon as someone picks one in the form, before saving and on a new entry too; an entry without a category counts as Uncategorized, as in ACF. When the taxonomy is not in the form, the saved terms decide. ACF decides the other rules, such as the template, for each entry.

The column beside the form has the settings of WordPress's own side panel, where the post type has them:

| Field | When | Shown by default |
| --- | --- | --- |
| On the website: Visible / Hidden | Always. Private only shows on an entry that is private already, so nobody makes one public by accident | Yes |
| Publish date | Always. Empty means the moment it goes live; a date in the future schedules it, as in WordPress. The list tags it Scheduled | Yes |
| Parent | Hierarchical post types, such as pages. The entry itself and its children cannot be chosen | Yes |
| Template | The theme has templates for the post type | Yes |
| Order (`menu_order`) | `page-attributes` | No |
| Slug | Post types with website pages | No |
| Allow comments | `comments` | No |
| Sticky | Posts | No |

An admin turns the others on in Setup. Lists can be sorted by publish date, slug and order.

Not supported yet: the author, a password, post formats and pingbacks.

## WooCommerce

With WooCommerce active, Products is a collection like any other (it has website pages, so it is on by default).

| Field | WooCommerce | Notes |
|---|---|---|
| Title, Description, Short description, Product image | post title, content, excerpt, featured image | Renamed to WooCommerce's words |
| Regular price, Sale price | `regular_price`, `sale_price` | Simple and external products. Variable and grouped products keep prices on their variations, so these are read-only there |
| SKU | `sku` | Must be unique, checked on save |
| Stock | `manage_stock` | "Set the status by hand" or "Count the quantity" |
| Quantity in stock | `stock_quantity` | Only when the quantity is counted; WooCommerce then sets the stock status |
| Stock status | `stock_status` | Only when set by hand |
| Product gallery | `gallery_image_ids` | |
| Categories, tags, brands | taxonomies | As for any post type |

Values are read and written through WooCommerce's product objects (`wc_get_product()`), never as loose meta. That way WooCommerce updates the active price, the stock status, its lookup tables and its caches, the same as in its own product screen. After publishing, the product is saved once more for the same reason. Its own meta keys (`_price`, `_stock`, …) are kept out of the loose meta fields.

Checked before saving, as WooCommerce does: the sale price must be lower than the regular price, prices cannot be below zero, and the SKU must be unique.

Not supported yet: variations, product type, sale dates, shipping (weight, size, class), tax, downloads, linked products and attributes. They stay in WooCommerce. Orders and coupons are not collections.

The plugin declares itself compatible with WooCommerce's order tables (HPOS): it never reads or writes orders.

## SEO (Yoast SEO)

With Yoast SEO active, entries get two tabs, Content and SEO, wherever Yoast has its box in the editor. Nothing needs setting up: the SEO fields belong to the entry, as ACF fields do. In Setup, each collection has a switch **SEO tab with the fields of Yoast SEO** to turn the tab off, and the field table lists the SEO fields in a group of their own, **SEO tab**, where they can be hidden, relabelled and put in order. They stay on their tab.

The SEO tab starts with a preview of the search result, as Google shows it: the SEO title and meta description while someone types, else what Yoast's template for the collection makes of the entry, with the number of characters against about 60 and 155. Then the fields:

| Field | Yoast meta (`_yoast_wpseo_…`) |
| --- | --- |
| SEO title, Meta description, Focus keyphrase | `title`, `metadesc`, `focuskw` |
| Show in search results: as the collection / yes / no (off by default) | `meta-robots-noindex` (0 / 2 / 1) |
| Search engines follow its links (off by default) | `meta-robots-nofollow` |
| Canonical URL (off by default), Cornerstone content | `canonical`, `is_cornerstone` |
| Social title, description and image, when Yoast's social settings are on | `opengraph-title`, `opengraph-description`, `opengraph-image` and `opengraph-image-id` |

They are saved and published like every other field. Yoast cleans the meta with its own rules and rebuilds its data for the entry, so the website shows the new title right after publishing. Values that mean "as the collection" are removed, as Yoast does itself.

Left out: Yoast's SEO and readability scores, which Yoast calculates in its own editor only; Premium features such as several keyphrases and redirects; and the SEO of categories and tags.

**Why three fields are off by default.** "Show in search results: No", "Follow links: No" and a wrong canonical URL can each take a page out of Google with one click. An admin turns them on in Setup where data managers should look after that.

## Field sources

Fields come from sources: WordPress itself, taxonomies, ACF, Meta Box, Pods, loose meta and WooCommerce. Each source finds the fields of a collection, reads their values and writes them when a change is published. An add-on can bring its own source by implementing `CollectionsDashboard\Sources\FieldSource`:

```php
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSource;

final class Ratings_Source implements FieldSource {
	public function name(): string { return 'ratings'; }

	// The name of the source on the Setup page.
	public function label(): string { return 'Ratings'; }

	public function fields( string $post_type, int $post_id = 0 ): array {
		return 'product' === $post_type ? array( Field::describe( 'ratings:stars', 'ratings', 'number', 'Stars', 'stars' ) ) : array();
	}

	public function read( array $field, int|string $object_id ): mixed { return get_post_meta( (int) $object_id, 'stars', true ); }

	public function write( array $field, int|string $object_id, mixed $value ): void { update_post_meta( (int) $object_id, 'stars', $value ); }
}

add_action( 'wpcollections_register_field_sources', static fn( $sources ) => $sources->add( new Ratings_Source() ) );
```

Its fields come after the built-in ones, then go through the `wpcollections_fields` filter like every other field. The older way, a field with a `source` of its own read and written through `wpcollections_read_value` and `wpcollections_write_value`, keeps working.

The built-in sources are, in form order: WordPress itself (`WordPressSource`), WooCommerce products (`WooCommerceSource`), taxonomies (`TaxonomySource`), ACF (`AcfSource`, also for options pages), Meta Box (`MetaBoxSource`), Pods (`PodsSource`) and loose meta (`MetaSource`). Loose meta leaves out keys another source already shows.

### Meta Box

Meta Box fields on posts show up with their meta box title as group, in the order of the box. Headings, dividers, custom HTML, buttons, hidden fields and tabs are left out, and so is a `taxonomy` field, since it sets the post's own terms, which the taxonomy source shows already.

| Meta Box type | In the app |
| --- | --- |
| text, textarea, password, wysiwyg, number, range, email, url, oembed, color, radio, select, select_advanced, checkbox_list, button_group, checkbox, switch | The matching field, editable |
| date | A date, editable when stored as `Y-m-d` or `Ymd`; read-only when stored as a timestamp or another format |
| single_image, image_advanced, image, image_upload | An image, or a gallery with its maximum |
| file_advanced, file, file_upload | A file, editable when it takes one file (`max_file_uploads` 1) |
| post, user, taxonomy_advanced | A link to entries, people or terms |
| datetime, time, map, and fields with `clone` | Read-only, with a line saying they can be changed in WordPress |

Values are read and saved through Meta Box itself (`rwmb_set_meta`), so its storage (several rows for a multiple field, custom tables) stays as Meta Box expects.

### Pods

The fields of a pod that extends or creates a post type show up with their Pods group as group, in the order of the group. Headings and HTML are left out.

| Pods type | In the app |
| --- | --- |
| text, slug, phone, password, email, website, oembed, paragraph, code, wysiwyg, number, currency, boolean, color | The matching field, editable |
| date, datetime, time | A date, a date and time, or a time, editable (Pods always stores `Y-m-d`, `Y-m-d H:i:s` and `H:i:s`) |
| relationship to a simple custom list | A select, radio buttons, or checkboxes when several are shown as checkboxes |
| relationship to a post type, users or a taxonomy | A link to entries, people or terms |
| file of images | An image, or a gallery with its limit |
| file of another kind | A file, editable when it takes one file |
| relationships to anything else, repeatable fields, fields read-only in Pods | Read-only, with a line saying why |

A field whose Pods access settings leave out the person using the app is read-only for them. Values are read and saved through Pods itself (`pods()->field()` and `->save()`), so table storage and relationship tables stay as Pods expects.

## Field types

What a field does with its value depends on its type: how the app gets it, how the form shows it, and how a value sent from the browser is made safe before it is stored. Each type is a class in `includes/FieldTypes/`, and the registry `FieldTypes` finds the one for a field. A type nobody registered is treated as text.

An ACF field can be edited in the app when there is a type for it, so an add-on that registers a type for an ACF field type (from ACF itself or another plugin) makes those fields editable. Extend `BasicType` for the usual defaults:

```php
use CollectionsDashboard\FieldTypes\BasicType;

final class Stars_Type extends BasicType {
	public function names(): array { return array( 'stars' ); }

	// Only called for a value that is not empty; the registry handles empty ones.
	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return is_numeric( $value ) ? max( 1, min( 5, (int) $value ) ) : null;
	}
}

add_action( 'wpcollections_register_field_types', static fn( $types ) => $types->add( new Stars_Type() ) );
```

A type registered for a name that is already taken replaces the built-in one. What a type can change:

| Method | Default | Use |
|---|---|---|
| `for_client( $field, $value )` | Text, or the value as it is | The stored value as the app gets it |
| `for_form( $field, $value )` | As it is | The value as the form shows it |
| `clean( $field, $value, $current )` | Text, through `wp_kses_post` for people who may not post HTML | What the browser sent as a safe value; `$current` is the value in use |
| `empty_value()` | `null` | The value of an empty field |
| `reports_invalid()` | `true` | Report "… is not valid." when a value that was sent cleans to nothing |
| `references()` | `null` | `media`, `posts`, `terms` or `users` when the value holds their ids, so the form gets their names and images |
| `item_limit( $field )` | `0` | The most items the field takes |
| `map_rows( $field, $value, $change )` | As it is | For fields with sub fields: calls `$change( $sub_fields, $row )` for each row |

The form shows a field of an unknown type as a text input. Give it a control of its own with `registerFieldControl( { match: { type: 'stars' }, render } )` (see [FIELD-UI.md](FIELD-UI.md)).

## Filters

```php
// Add or remove post types before anything else.
add_filter( 'wpcollections_post_types', function ( array $post_types ) {
	unset( $post_types['event'] );
	return $post_types;
} );

// Change which collections are on before an admin saves Setup.
add_filter( 'wpcollections_enabled_by_default', function ( bool $on, WP_Post_Type $post_type ) {
	return 'ticket' === $post_type->name ? true : $on;
}, 10, 2 );
```

These hooks change fields from any source. Before field sources, another plugin added fields through them, and that keeps working:

| Hook | Arguments | Use |
|---|---|---|
| Filter `wpcollections_fields` | `$fields, $post_type, $post_id` | Add, remove or rename fields. A field with a `source` of its own is read and written through the next two hooks. `listPreference` (lower first, `null` for never) picks the default list columns |
| Filter `wpcollections_read_value` | `$value, $field, $object_id` | Return the value of your own field |
| Action `wpcollections_write_value` | `$field, $object_id, $value` | Store the value of your own field when it is published |
| Filter `wpcollections_read_only_reason` | `$reason, $field, $object_id` | Return a reason to make a field read-only for one entry |
| Filter `wpcollections_entry_problems` | `$problems, $fields, $values, $kind, $object_id` | Add checks that look at several fields; `$problems` are messages by field id |
| Filter `wpcollections_media_usage` | `$used, $attachment_id` | Add places that use a file (`kind`, `id`, `title`, `collection`), so it is not removed while in use |
| Filter `wpcollections_can` | `$allowed, $action, $kind, $id` | Allow or refuse `read`, `edit`, `publish` or `remove` for one entry or single |

## Access

Data managers and administrators reach every entry of collections that are on, and nothing else.

Which roles may open the app is set on **Collections → Permissions** in wp-admin. That page also changes what each role may do with content (only content capabilities, never `unfiltered_html`, settings, plugins or users; the administrator role is never changed) and adds roles of your own, starting from another role. Data manager is added next to someone's role, never instead of it.

People in a role that uses Collections work there only: the WordPress dashboard, toolbar and application passwords are closed for them. An administrator can open the dashboard per role (on the Permissions page) or per person (on Edit User, next to "Show Toolbar"); a person's own setting comes first. It stays closed for data managers unless opened per person, and administrators (`manage_options`) are never closed out. A closed dashboard is about where people work, not a security boundary: what they may change is still decided by their capabilities.

Everyone else who may open the app follows their WordPress role, checked with `current_user_can()` on every read, save, publish and remove, so a post type's own capabilities (`capability_type`) count too:

| Role | Entries |
| --- | --- |
| Editor | Changes, publishes and removes every entry |
| Author | Changes, publishes and removes their own entries; views the rest |
| Contributor | Changes their own drafts; **Send for review** makes a new entry Pending. Cannot upload files |

Someone sees other people's drafts only when they may change them. An entry they may view but not change opens read-only, with a line saying who can change it. The list of changes to publish only holds changes they may publish. A single (ACF options page) needs the page's own capability.
