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

ACF or ACF Pro is optional. Without it you still manage WordPress fields, taxonomies and meta fields.

== For developers ==

* Filter `wpcollections_post_types` (WP_Post_Type[]): add or remove collections.
* Action `wpcollections_published` ($kind, $object_id): runs after something went live, for clearing a cache or starting a build.
* `acf/save_post` runs on publish, as it does in WordPress.
* WordPress abilities (6.9+) for AI assistants and automations: list, read, save, create, publish and discard content, with the same checks as the app. Filter `wpcollections_ability` changes or removes one. See docs/ABILITIES.md.
* Build the interface with `npm install` and `npm run build`.
