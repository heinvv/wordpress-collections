# Which post types become collections

Every post type with an admin screen (`show_ui`) becomes a collection by itself. Setup decides which of them data managers see.

## On or off by default

| Post type | Default | Examples |
| --- | --- | --- |
| Has pages on the website (`is_post_type_viewable()`) | On | Posts, pages, books, events, team members |
| No pages on the website | Off, listed in Setup | Orders, form entries, logs, internal plugin data |
| No admin screen, or on the ignore list | Not listed | Revisions, menus, templates, ACF and Elementor internals, WooCommerce products and orders, media |

Once an admin saves a collection in Setup, that choice wins over the default.

**Why this split.** The plugin finds content by itself, so most sites need no setup (see [IDENTITY.md](IDENTITY.md)). But post types without website pages are usually a plugin's own records, and editing those outside the plugin can break it. Other plugins draw the same line: SEO plugins such as Yoast SEO and Rank Math turn on public post types only, and translation plugins such as Polylang and WPML leave everything off until chosen.

## The form

The form follows what a post type supports: title, editor (content), excerpt and thumbnail (featured image). Every taxonomy with an admin screen becomes a terms field, and ACF field groups and registered meta are added as for posts.

Not supported yet: the parent and order of hierarchical post types (`page-attributes`), and comments.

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

## Access

Data managers reach entries of collections that are on, and nothing else. A post type with its own capabilities (`capability_type`) does not change that yet. The permissions plan covers it.
