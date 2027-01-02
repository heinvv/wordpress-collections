# Which post types become collections

Every post type with an admin screen (`show_ui`) becomes a collection by itself. Setup decides which of them show in Collections.

## § Setup

Setup lists every collection, the ones that are off included, with the fields of each. An administrator turns collections on or off and picks the fields for the form and the list. Each collection has two tabs. **Form** shows its form the way it shows in Collections. **List** shows its list with a few entries, and the chips under it turn columns on and off; the columns come in the order of the form. Dragging the fields, or their arrow buttons, sets the order of the form and which fields go in the side column; clicking a field's name gives it a label in Collections, and the eye hides it from the form. In the form, fields sit in rows. A field's width button makes a field take a whole row, half a row or a third of one, and fields of the same width sit next to each other. **Add row** makes an empty row of two or three columns to drop fields into, and a field dropped next to another takes that field's width. A wysiwyg, group, repeater or flexible content field always takes a whole row. A width set in ACF (the field's wrapper width) is where the width starts: up to 40% is a third and up to 60% a half. ACF itself is never changed. Headings divide the form into sections. ACF tabs and accordions are where they start, and with more than one field group each group is a heading. Click a heading to rename it. A field dropped next to another, or onto a heading, goes under that heading. A field's arrows take it past a heading, and its width and heading menu puts it under another heading or a new one. Once Setup is saved, its headings win over ACF's; a field that is new later gets its heading from ACF. A `section` set in code still wins. The key, source and type of a field are under its info button. A group, repeater or flexible content field shows the fields inside it, as the form does. Field groups can be for some entries only, such as one page or template. With more than one field group, or one for some entries only, each field names its group and, in ACF's own words, which entries that is for ("Home page fields, only where Page is Home"). Setup shows **Every field**, the fields of all entries. **One entry** has a search to find an entry by its title, and then shows the fields that entry gets, as ACF decides it for the WordPress editor. The order and labels are the same for all entries. Fields that are new later go to the end. Rules in code (`before`, `after`, `placement` and `width` in [FIELD-UI.md](FIELD-UI.md)) still win over the order and widths from Setup; a label from Setup wins over a label from code.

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

Fields with ACF conditional logic show and hide while someone fills in the form, as in the WordPress editor, inside groups and repeater rows too.

**Page beside the form.** On an entry with a page on the website, "Page beside the form" shows that page next to the form with the saved changes in it, before they are published. It reloads after each save and keeps its scroll position. The page is the theme's own, opened with a signed address that only works for someone who may change the entry. For that one request, the waiting values are written to memory instead of the database: post meta writes are caught and database writes are blocked. The preview shows the title, content, excerpt, featured image, ACF fields and registered meta. Values from other sources (SEO plugins, Meta Box, Pods, WooCommerce, terms) show once published.

The column beside the form has the settings of WordPress's own side panel, where the post type has them:

| Field | When | Shown by default |
| --- | --- | --- |
| On the website: Visible / Hidden | Always. Private only shows on an entry that is private already, so nobody makes one public by accident | Yes |
| Publish date | Always. Empty means the moment it goes live; a date in the future schedules it, as in WordPress. The list tags it Scheduled | Yes |
| Author | `author`. Only people whose role may write in the post type can be chosen. Only people who may change everyone's entries (`edit_others_posts`) can change it; others see who wrote it. Empty means whoever made the entry | No |
| Parent | Hierarchical post types, such as pages. The entry itself and its children cannot be chosen | Yes |
| Template | The theme has templates for the post type | Yes |
| Order (`menu_order`) | `page-attributes` | No |
| Slug | Post types with website pages | No |
| Allow comments | `comments` | No |
| Sticky | Posts | No |

An admin turns the others on in Setup. Lists can be sorted by publish date, slug and order.

Left out on purpose: a password, post formats and pingbacks. They stay in WordPress.

### Saving, publishing and tabs

- **Saving by itself.** A change to an entry is saved by itself two seconds after the last keystroke. It is not on the website until someone publishes it. A new entry is only saved when someone clicks Save, so nobody creates entries by accident.
- **The bar at the bottom.** It says where the entry stands ("Changes not on the website yet. Saved 2 min ago."), with Publish (or Send for review) as the one main button. Discard changes and Remove entry are under ⋯.
- **To fix.** When a field has a problem, "N to fix" appears beside Publish. Its list goes to each field, in another tab too.
- **Someone else editing.** The entry is held with WordPress's own post lock while it is open, and the lock is renewed every minute. Someone who opens it meanwhile, here or in the WordPress editor, sees who is editing. They can take it over or go back to the list.
- **History.** The column beside the form ends with what happened to the entry in Collections: created, saved, published, sent for review or discarded, by whom, when, and which fields changed. The last 25 lines are kept.
- **Tabs for long forms.** A form with 8 fields or more and more than one part (ACF field groups or tabs) shows each part as a tab. Shorter forms stay on one page.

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

## SEO (Yoast SEO, Rank Math, All in One SEO)

With an SEO plugin active, entries get two tabs, Content and SEO, wherever that plugin has its box in the editor. Nothing needs setting up: the SEO fields belong to the entry, as ACF fields do. In Setup, each collection has a switch **SEO tab with the fields of …**, naming the plugin, to turn the tab off, and the field table lists the SEO fields in a group of their own, **SEO tab**, where they can be hidden, relabelled and put in order. They stay on their tab.

**Every active SEO plugin.** With several SEO plugins active, as while moving from one to another, the tab has the fields of each, in this order: Yoast SEO, Rank Math, All in One SEO. Each plugin's fields sit in a section with its name, such as "Rank Math · Social media", so it is clear which title the website shows. Setup names them all, and the switch for the tab stays while one of them still has its box for the collection.

The SEO tab starts with a preview of the search result, as Google shows it: the SEO title and meta description while someone types, else what the plugin's template for the collection makes of the entry, with the number of characters against about 60 and 155. The preview knows the words of each plugin's templates: Yoast's `%%title%%`, Rank Math's `%title%` and AIOSEO's `#post_title`, with the separator, site title and tagline. Words it does not know are left out (AIOSEO's stay as they are), so the preview can be a little shorter than the real result.

**Why three fields are off by default.** "Show in search results: No", "Follow links: No" and a wrong canonical URL can each take a page out of Google with one click. An admin turns them on in Setup where data managers should look after that.

Left out with every plugin: SEO and readability scores, which the plugins calculate in their own editors; schema; premium features; and the SEO of categories and tags. The plugins' own permissions for their SEO settings (such as Rank Math's and AIOSEO's capabilities) are not checked: who sees which SEO fields is set up in Collections.

### Yoast SEO

| Field | Yoast meta (`_yoast_wpseo_…`) |
| --- | --- |
| SEO title, Meta description, Focus keyphrase | `title`, `metadesc`, `focuskw` |
| Show in search results: as the collection / yes / no (off by default) | `meta-robots-noindex` (0 / 2 / 1) |
| Search engines follow its links (off by default) | `meta-robots-nofollow` |
| Canonical URL (off by default), Cornerstone content | `canonical`, `is_cornerstone` |
| Social title, description and image, when Yoast's social settings are on | `opengraph-title`, `opengraph-description`, `opengraph-image` and `opengraph-image-id` |

They are saved and published like every other field. Yoast cleans the meta with its own rules and rebuilds its data for the entry, so the website shows the new title right after publishing. Values that mean "as the collection" are removed, as Yoast does itself.

### Rank Math

| Field | Rank Math meta (`rank_math_…`) |
| --- | --- |
| SEO title, Meta description | `title`, `description` |
| Focus keywords, separated by commas; the first is the main one | `focus_keyword` |
| Show in search results: as the collection / yes / no (off by default) | `robots`: `index` or `noindex` in the list |
| Search engines follow its links: as the collection / yes / no (off by default) | `robots`: `nofollow` in the list |
| Canonical URL (off by default), Pillar content | `canonical_url`, `pillar_content` (`on`) |
| Social title, description and image (Rank Math's Facebook ones, which other networks use too) | `facebook_title`, `facebook_description`, `facebook_image` and `facebook_image_id` |

Values are cleaned with Rank Math's own sanitizer and empty ones are removed, as Rank Math's editor does. Rank Math fills in its variables when the page is shown, so the website has the new title right after publishing. The tab is where Rank Math has its box: not for post types where its Titles & Meta settings turn the box off.

Rank Math keeps the robots as one list, such as `['noindex', 'nofollow']`; an empty list means "as the collection", and a list replaces the collection's robots as a whole. So the two robots fields write the list together: a change to one starts from the collection's robots and keeps the other, as well as robots such as `noarchive`; when both are back to "as the collection", the list is removed. After choosing "as the collection" for one field while the other has a choice of its own, both read as a choice of their own.

### All in One SEO

AIOSEO (4.9.8 or newer) keeps its SEO data in a table of its own, `aioseo_posts`, not in post meta. The fields are read and written only through AIOSEO's own Post model (`AIOSEO\Plugin\Common\Models\Post::getPost()` and `savePost()`), as AIOSEO's quick edit does: it cleans the values, changes only the fields it is given, refreshes its cache and social image data, copies the texts to `_aioseo_…` meta for translation plugins and tells its add-ons. Older versions of AIOSEO reset the fields they are not given, so there the SEO tab is not offered.

| Field | AIOSEO column |
| --- | --- |
| SEO title, Meta description | `title`, `description` |
| Focus keyphrase | `focus_keyword`, and the focus in `keyphrases`, keeping the additional keyphrases |
| Show in search results / Search engines follow its links: as the collection / yes / no (off by default) | `robots_default`, `robots_noindex`, `robots_nofollow` |
| Canonical URL (off by default), Cornerstone content | `canonical_url`, `pillar_content` |
| Social title, description and image, when AIOSEO's Facebook settings are on | `og_title`, `og_description`, `og_image_type` `custom_image` with `og_image_custom_url` |

AIOSEO's robots are all or nothing too: "use the default settings", or the post's own set. The two robots fields work as with Rank Math: a change starts from the collection's robots, and the post goes back to the defaults when both fields are back to "as the collection". The social image field shows an image chosen for the entry only; AIOSEO's other choices, such as the featured image, count as "empty". Left out as well: additional keyphrases, the Twitter fields, sitemap priority and AIOSEO Pro.

## Field sources

Fields come from sources: WordPress itself, taxonomies, ACF, Meta Box, Pods, loose meta, WooCommerce and the SEO plugins. Each source finds the fields of a collection, reads their values and writes them when a change is published. An add-on can bring its own source by implementing `CollectionsDashboard\Sources\FieldSource`:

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

The built-in sources are, in form order: WordPress itself (`WordPressSource`), WooCommerce products (`WooCommerceSource`), taxonomies (`TaxonomySource`), ACF (`AcfSource`, also for options pages), Meta Box (`MetaBoxSource`), Pods (`PodsSource`), loose meta (`MetaSource`), then Yoast SEO (`YoastSource`), Rank Math (`RankMathSource`) and All in One SEO (`AioseoSource`). Loose meta leaves out keys another source already shows.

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
| Filter `wpcollections_appearance_preview_entry` | `$post_id` (0) | The entry the Appearance preview opens; see [THEMES.md](THEMES.md#which-entry-the-preview-opens) |
| Filter `wpcollections_media_usage` | `$used, $attachment_id` | Add places that use a file (`kind`, `id`, `title`, `collection`), so it is not removed while in use |
| Filter `wpcollections_media_folder_sources` | `$sources` | Media folders from another plugin: add a `MediaFolders\FolderSource` (folders, query_args, move). The first active source is used |
| Filter `wpcollections_can` | `$allowed, $action, $kind, $id` | Allow or refuse `read`, `edit`, `publish` or `remove` for one entry or single |

## Access

Data managers and administrators reach every entry of collections that are on, and nothing else. Data managers lose that once their role is changed on the Permissions page; they then follow its capabilities.

Which roles may open the app is set on **Collections → Permissions** in wp-admin. On a new site, activating the plugin opens the **setup guide** (Welcome, People, Content, Address, Done). Its People step offers the default: editors, authors and contributors work in Collections only, with the WordPress dashboard closed, and a shop manager keeps both. Nothing changes for anyone until an administrator confirms that step, so nobody loses wp-admin in the middle of their work. Until the guide is finished, the Collections pages in wp-admin show "Finish setting up", with Continue and "I'll set it up myself". Permissions marks each role "Default" or "Changed", has "Back to the default", and links to the guide to run it again. Data manager is shown apart from the WordPress roles, as the role Collections adds. People whose dashboard is closed see a one-time note in the app that says so. A site that had the plugin before keeps its roles as they were and gets no guide, and switching the plugin off and on again does not start it again. That page also changes what each role may do with content (only content capabilities, never `unfiltered_html`, settings, plugins or users; the administrator role is never changed) and adds roles of your own, starting from another role. Data manager is added next to someone's role, never instead of it. The page compares the roles in one table, a permission per row and a role per column, each role linking to its own page. Data managers may change everything in Collections until an administrator changes what the Data manager role may do; from then on they may do what is ticked, in Collections and in WordPress, and collections with their own capabilities (such as WooCommerce products) follow those too. "Let data managers change everything" on the role's page goes back.

People in a role that uses Collections work there only: the WordPress dashboard, toolbar and application passwords are closed for them. On the Permissions page, each role has one **Works in** choice, with the same three answers as the setup guide: **Collections Dashboard. No access to WP-Admin**, **Collections and WP-Admin** (the dashboard stays open) or **No access to Collections** (the role keeps WordPress as it is and can't sign in to Collections). An administrator can also open the dashboard per person (on Edit User, next to "Show Toolbar"); a person's own setting comes first. It stays closed for data managers unless opened per person, and administrators (`manage_options`) are never closed out. A closed dashboard is about where people work, not a security boundary: what they may change is still decided by their capabilities.

Everyone else who may open the app follows their WordPress role, checked with `current_user_can()` on every read, save, publish and remove, so a post type's own capabilities (`capability_type`) count too:

| Role | Entries |
| --- | --- |
| Editor | Changes, publishes and removes every entry |
| Author | Changes, publishes and removes their own entries; views the rest |
| Contributor | Changes their own drafts; **Send for review** makes a new entry Pending. Cannot upload files |

Someone sees other people's drafts only when they may change them. An entry they may view but not change opens read-only, with a line saying who can change it. The list of changes to publish only holds changes they may publish. A single (ACF options page) needs the page's own capability.
