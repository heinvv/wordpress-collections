=== Collections Dashboard ===
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPL-2.0-or-later

A clean, light way to manage your website content.

== Description ==

Collections Dashboard opens at yoursite.com/data. It finds your post types, ACF fields, options pages, taxonomies and meta fields by itself.

= § Your content, in one list =

Every post type, product and options page becomes a collection, found by itself from WordPress, ACF and WooCommerce. Search, filter and sort it like a table (screenshot 1).

= § One form per entry =

An entry opens as one plain form with every field. Administrators also see the key of each field. ACF or ACF Pro is optional: without it you still manage WordPress fields, taxonomies and meta fields (screenshots 2 and 7).

= § Saved is not yet live =

Changes are saved apart from the website, and the bar at the top counts what is waiting. Someone with the right to publish checks them and sends them live (screenshot 3).

= § A place of its own =

The role "Data manager" can only use this place, with its own media library: the WordPress dashboard, the core REST API for editing and application passwords stay closed for it. Administrators give people access, or invite them by email, on the Permissions page (screenshot 4).

= § The administrator decides =

Setup chooses the address and, per collection, which fields are shown in the form and the list, in which order and under which label. New fields appear by themselves (screenshot 5).

= § Your look, not ours =

Fourteen templates, colours for light and dark mode, fonts, text size, corners, density and style, a logo and name, and a sign-in page of its own, tried live before saving, plus custom CSS. The app takes your brand, not the plugin's (screenshot 6).

With WooCommerce, products are a collection with their prices, SKU, stock and gallery.

== For developers ==

* WordPress abilities (6.9+) for AI assistants and automations: list, read, save, create, publish and discard content, with the same checks as the app, and for administrators, read and change the appearance and apply or save templates. Filter `wpcollections_ability` changes or removes one. See docs/ABILITIES.md.
* Filter `wpcollections_post_types` (WP_Post_Type[]): add or remove collections.
* Action `wpcollections_published` ($kind, $object_id): runs after something went live, for clearing a cache or starting a build.
* Filters `wpcollections_fields`, `wpcollections_read_value`, `wpcollections_read_only_reason` and `wpcollections_entry_problems`, and action `wpcollections_write_value`: add fields with a source of your own. See docs/COLLECTIONS.md.
* `wpcollections_customize_field( $match, $changes )`: change the label, width, place, order or control of chosen fields, or make them read-only. Action `wpcollections_enqueue_scripts` and `window.wpCollections.registerFieldControl()`: your own React control for a field. See docs/FIELD-UI.md.
* `wpcollections_add_to_slot( $slot, $html, $priority )` and `wpCollections.registerSlot()`: your own content, such as agency branding, in the sidebar, header or footer of the app. See docs/SLOTS.md.
* `acf/save_post` runs on publish, as it does in WordPress.
* Filters `wpcollections_theme` and `wpcollections_custom_css`: set the app's theme or CSS in code. Every colour and corner is a CSS variable (`--wpc-*`). See docs/THEMES.md.
* Source code and build tools: https://github.com/heinvv/wordpress-collections. Build the interface with `npm ci` and `npm run build`, or make an installable zip with `npm run zip`.

== Screenshots ==

1. A collection: WooCommerce products with their prices, SKU and stock, and an ACF field, Capacity.
2. An entry: one form with its text, prices, picture and categories.
3. Changes to publish: each change shows what is different before it goes live.
4. Media: the site's files, without the WordPress dashboard.
5. Setup in the WordPress dashboard: the address of the app and the fields per collection.
6. Appearance in the WordPress dashboard: five themes, corners, density, font and an accent colour, with the app as a live preview.
7. Dark mode: the same form, the same contrast.

== Changelog ==

= 0.1.0 =
* First beta: collections for post types, ACF and WooCommerce, changes to publish, media, setup, appearance themes, and light and dark mode.
