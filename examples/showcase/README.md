# Example: the showcase

One add-on that uses every way to extend Collections, around an **Events** collection. Each part is a file in `parts/` that stands on its own: read one to see how a feature works, or take it out of the list in `showcase.php` to switch it off.

There is no build step. Put the folder in `wp-content/plugins/` and activate "Collections showcase". Activating it adds three sample events if there are none yet. Events is a collection of its own; if an administrator has saved Setup before, turn it on there.

## What is where

| Part | Shows | Uses |
|---|---|---|
| `parts/events.php` | The Events post type, its registered post meta, a post type left out of Collections, and related events picked from a list | `wpcollections_post_types`, `wpcollections_enabled_by_default`, `wpcollections_meta_relation` |
| `parts/rating-field.php` | A "Rating" field with its own source and type | `wpcollections_register_field_sources`, `wpcollections_register_field_types` |
| `parts/ticket-link-field.php` | A "Ticket link" field kept in an option, without a source class | `wpcollections_fields`, `wpcollections_read_value`, `wpcollections_write_value` |
| `parts/field-layout.php` | Sections (they become tabs), widths, order, the side column, a button group, a read-only field, a hidden field, and read-only fields for archived events | `wpcollections_customize_field()`, `wpcollections_read_only_reason` |
| `parts/rules.php` | A sale price lower than the price, an end after the start, archived events that only administrators remove, and no changes going live for events that have ended | `wpcollections_entry_problems`, `wpcollections_can`, `wpcollections_before_publish` |
| `parts/activity.php` | The last five things people did, shown on the review page | `wpcollections_saved`, `wpcollections_published`, `wpcollections_discarded` |
| `parts/slots.php` | A help card in the sidebar, a line in the footer that administrators don't see, and the activity above the review | `wpcollections_add_to_slot()`, `wpcollections_slot` |
| `parts/look.php` | The Ocean template with a primary colour of its own, CSS for one field, a stylesheet, and the Appearance preview opening an event | `wpcollections_theme`, `wpcollections_custom_css`, `wpcollections_enqueue_scripts`, `wpcollections_appearance_preview_entry` |
| `parts/media.php` | Posters counting as files in use, and media folders of its own | `wpcollections_media_usage`, `wpcollections_media_folder_sources` |
| `parts/access.php` | AI assistants may save but not publish, signing in on wp-login.php, and translations shipped with the add-on | `wpcollections_ability`, `wpcollections_sign_in_page`, `wpcollections_translation_directories` |
| `parts/scripts.php`, `app.js`, `collections.css` | The stars control, the price with VAT under it, a check in the browser, handlers after publishing and creating, and components in four slots | `registerFieldType`, `registerFieldControl`, `registerCheck`, `on`, `registerSlot` |

Two parts change the whole site only when you ask for them, in `wp-config.php`:

- `define( 'COLLECTIONS_SHOWCASE_FOLDERS', true );` uses the showcase's folders instead of the site's folder plugin.
- `define( 'COLLECTIONS_SHOWCASE_SIGNS_IN_ON_WP_LOGIN', true );` sends people to wp-login.php.

The walk-through of each hook is in [docs/DEVELOPERS.md](../../docs/DEVELOPERS.md). For an add-on with JSX and a bundler, start from [`examples/react-addon`](../react-addon).
