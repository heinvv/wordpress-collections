# Abilities

Collections offers its work as WordPress abilities (the [Abilities API](https://developer.wordpress.org/apis/abilities-api/), in WordPress 6.9 and later). AI assistants, MCP clients, automations and other plugins can then manage content the way the app does: with the same checks, for the same people, and with nothing going live by accident. Administrators can also change how Collections looks through them.

On WordPress before 6.9 nothing is registered, and the rest of the plugin works as before.

## The abilities

The content abilities are in the category `collections`. All are shown in the REST API (`/wp-json/wp-abilities/v1/…`).

| Ability | Changes something | What it does |
|---|---|---|
| `collections-dashboard/list-collections` | no | Collections and options pages that are on, entry counts, number of waiting changes |
| `collections-dashboard/get-fields` | no | The fields of a collection: id, label, type, required, choices, and whether they can be changed here |
| `collections-dashboard/list-entries` | no | 25 entries per page; search, and filter on visible, hidden or changed |
| `collections-dashboard/get-entry` | no | One entry or options page with its values, including saved changes, and the names of linked items |
| `collections-dashboard/save-entry` | yes | New values by field id. The change waits; it is not on the website yet |
| `collections-dashboard/create-entry` | yes | A new entry that stays off the website until published |
| `collections-dashboard/list-changes` | no | Every waiting change, with old and new values |
| `collections-dashboard/publish-changes` | yes (destructive) | Puts waiting changes on the website. Returns a conflict when someone changed a field in WordPress in the meantime, unless `overwrite` is true |
| `collections-dashboard/discard-changes` | yes (destructive) | Throws waiting changes away; a new entry that was never published is removed |

### Appearance

In the category `collections-appearance`, for administrators only (the capability `wpcollections_administer`), the same as the Appearance page.

| Ability | Changes something | What it does |
|---|---|---|
| `collections-dashboard/get-appearance` | no | The current settings, the values each may have (`choices`), the custom CSS, the name at the top, and the built-in and saved templates |
| `collections-dashboard/change-appearance` | yes | Changes settings in `theme`; those left out keep their value. Colours are merged per mode, and an empty colour goes back to the template's. `css` replaces the custom CSS, `name` the name at the top |
| `collections-dashboard/apply-template` | yes | A built-in template by name (it keeps the text size and the side of the menu), or a saved template by id or name (with its custom CSS) |
| `collections-dashboard/save-template` | yes | Saves the current settings and custom CSS as a template of your own |

Unlike content, an appearance change does not wait: everyone sees it from the next page they open. Values that are not among the choices fall back to the default, as on the Appearance page. Only people with the `edit_css` capability may change the custom CSS; for others, `css` gives an error and templates are applied without their CSS.

The `readonly`, `destructive` and `idempotent` annotations are set, so a client can ask before it runs the ones that change the website.

## Rules

- **Who:** people who may open Collections (administrators, data managers and the roles that use Collections), the same as the app. Others get an error. Per entry, their WordPress role and `wpcollections_can` decide, as in the app.
- **What:** only collections that are on in Setup, and only fields that are in the form. Fields the app cannot change are listed with `editable: false` and a `notice`.
- **Checks:** values are cleaned and checked as in the app (required fields, ACF validation, allowed choices). Problems come back as a `wpcollections_invalid` error with a message per field id in `data.fields`.
- **Nothing live by accident:** saving and creating only keep the change aside. An assistant needs `publish-changes` to put it on the website, and a person can review it first under "Review and publish" in the app.

## Using them

From PHP:

```php
$result = wp_get_ability( 'collections-dashboard/save-entry' )->execute( array(
	'id'     => '42',
	'values' => array( 'core:post_title' => 'Spring menu' ),
) );
```

Over REST, as a signed-in person or with an application password:

```
POST /wp-json/wp-abilities/v1/abilities/collections-dashboard/save-entry/run
{ "input": { "id": "42", "values": { "core:post_title": "Spring menu" } } }
```

For AI assistants: the [MCP Adapter](https://github.com/WordPress/mcp-adapter) turns abilities into MCP tools, so an assistant such as Claude can list, read, change and publish content through them.

## Changing or leaving out an ability

```php
// Assistants may save, but only people publish.
add_filter( 'wpcollections_ability', function ( ?array $arguments, string $name ) {
	return 'collections-dashboard/publish-changes' === $name ? null : $arguments;
}, 10, 2 );
```
