=== WordPress Collections ===
Requires at least: 6.5
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPL-2.0-or-later

A clean place to manage your site's content, outside the WordPress dashboard.

== Description ==

WordPress Collections opens at yoursite.com/data. It finds your post types, ACF fields, options pages, taxonomies and meta fields by itself.

* Changes are saved apart from the website, and go live when someone publishes them.
* The role "Data manager" can only use this place. The WordPress dashboard, the core REST API for editing and application passwords stay closed for it.
* Administrators give people access, choose the address, and decide per field what is shown.
* Appearance: five themes (Repository, Paper, Slate, Contrast, Compact), corners, density, font and an accent colour, tried live before saving, plus custom CSS.

ACF or ACF Pro is optional. Without it you still manage WordPress fields, taxonomies and meta fields.

With WooCommerce, products are a collection with their prices, SKU, stock and gallery.

== For developers ==

* WordPress abilities (6.9+) for AI assistants and automations: list, read, save, create, publish and discard content, with the same checks as the app. Filter `wpcollections_ability` changes or removes one. See docs/ABILITIES.md.
* Filter `wpcollections_post_types` (WP_Post_Type[]): add or remove collections.
* Action `wpcollections_published` ($kind, $object_id): runs after something went live, for clearing a cache or starting a build.
* Filters `wpcollections_fields`, `wpcollections_read_value`, `wpcollections_read_only_reason` and `wpcollections_entry_problems`, and action `wpcollections_write_value`: add fields with a source of your own. See docs/COLLECTIONS.md.
* `wpcollections_customize_field( $match, $changes )`: change the label, width, place, order or control of chosen fields, or make them read-only. Action `wpcollections_enqueue_scripts` and `window.wpCollections.registerFieldControl()`: your own React control for a field. See docs/FIELD-UI.md.
* `wpcollections_add_to_slot( $slot, $html, $priority )` and `wpCollections.registerSlot()`: your own content, such as agency branding, in the sidebar, header or footer of the app. See docs/SLOTS.md.
* `acf/save_post` runs on publish, as it does in WordPress.
* Filters `wpcollections_theme` and `wpcollections_custom_css`: set the app's theme or CSS in code. Every colour and corner is a CSS variable (`--wpc-*`). See docs/THEMES.md.
* Build the interface with `npm install` and `npm run build`, or make an installable zip with `npm run zip`.
