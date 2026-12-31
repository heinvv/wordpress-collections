# Architecture

How the code is divided, and where a change belongs. For developers who work on the plugin itself. To extend it from your own plugin, start with [COLLECTIONS.md](COLLECTIONS.md), [FIELD-UI.md](FIELD-UI.md) and [SLOTS.md](SLOTS.md).

## The parts

```
React app (src/)
   │  JSON over collections-dashboard/v1
RestController → Http/*Routes        Abilities (AI assistants, automations)
   │                                     │
   └──────────────► Entries ◄────────────┘
                      │  one class per task in Entries/
        ┌─────────────┼──────────────┐
   Permissions   StagedChanges   FieldDetector, FieldValues
                                     │
                         Sources/ (where fields live)
                         FieldTypes/ (what a value is)
```

Each layer only uses the ones below it. `Plugin::start()` creates every object and passes it what it needs; no class looks up another one by itself.

| Layer | Knows | Doesn't know |
|---|---|---|
| `Http/` | Routes, requests, status codes | How saving or publishing works |
| `Entries/` | What saving, publishing and discarding mean | HTTP, and where a field is stored |
| `Sources/` | One plugin's fields: finding, reading, writing | Waiting changes, permissions |
| `FieldTypes/` | One kind of value: shaping, cleaning, checking | Where the value is stored |

## What happens to a change

1. **Save.** `SaveEntry` cleans each value, compares it with the website and keeps only what differs, through `StagedChanges`. The website stays as it is. Opening the entry again gives both values of each changed field, `values` and `website`, so the form can show them together.
2. **Review.** `ReviewChanges` lists what is waiting, with the old and the new value.
3. **Publish.** `PublishChanges` first checks whether someone changed the same field in WordPress in the meantime. Then it writes each value through its field source. Someone who may not publish sends the entry for review instead.
4. Or **discard**: `DiscardChanges` forgets the change. A new entry goes to the trash.

Waiting changes are stored in the post's meta (`_wpcollections_staged`), or in an option for options pages. Only `StagedChanges` knows that. `Entries\Change` is one such set of changes in memory.

## Posts and options pages

Collections edits two kinds of items: posts ("entry") and ACF options pages ("single"). What differs between them is in `Entries\PostItem` and `Entries\OptionsPageItem`. If you want to write `if ( 'single' === $kind )` in a task, add a method to `Entries\Item` instead.

## Where does my change go?

| I want to… | Go to |
|---|---|
| support another field plugin | A new class in `Sources/`, like `PodsSource`, or from an add-on |
| support another kind of field | A new class in `FieldTypes/`, and a control in `src/fields/` |
| change what saving or publishing does | The task in `Entries/` |
| change who may do something | `Permissions`; the app gets the answers in `can` |
| add a route | The area in `Http/` |
| change the form | `src/pages/useEntryForm.ts` for what it knows, `useEntryActions.ts` for what it does, `ItemEditor.tsx` for how it looks |
| change a wp-admin page | The screen in `src/admin/` for what it shows; `Http/SetupRoutes`, `Http/PermissionsRoutes` or `Http/AppearanceRoutes` (on the shared `Http/AdminRoutes`) for what it reads and saves; `SetupAdmin`, `AppearanceAdmin`, `AdminMenu`, `Roles` or `People` for the rules. Every screen shares the sticky bar in `AdminLayout.tsx` (the Collections Dashboard logo, the page's name, saved state, Discard and Save); the screen's title and intro sit below it and scroll away: a screen that saves calls `useHeaderSave()` with its state instead of drawing its own Save button |
| add or change a text in the app | `__()` from `@wordpress/i18n`, with the domain: [TRANSLATING.md](TRANSLATING.md) |

## Choices, and why

- **Fields are arrays, not objects.** Filters such as `wpcollections_fields` hand them to other plugins, and the app gets them as JSON. `Sources\Field::describe()` makes sure every key is there.
- **No `Domain`, `Application` and `Infrastructure` folders.** The layers are there, under names that say what they do. `Sources` and `FieldTypes` are also part of what add-ons use, so moving them would break those.
- **`StagedChanges` is one class for posts and options pages.** It only reads and writes, and nothing else depends on where. A second way of storing changes would be the moment to put an interface in front of it.
- **No Composer packages in the plugin.** The autoloader in `collections-dashboard.php` finds classes by namespace, as PSR-4 does. Composer is for development only.

## Tests

| What | Where |
|---|---|
| Rules without WordPress: conditions, field types, sources | `tests/Unit` |
| What the REST API does, per role | `tests/Integration` |
| Real field plugins: ACF, Meta Box, Pods | `docker/checks` |
| The form, controls and logic of the app | `src/**/*.test.ts(x)` |
| How components look, and accessibility | `src/**/*.stories.tsx` |

More about running them: [tests/README.md](../tests/README.md).
