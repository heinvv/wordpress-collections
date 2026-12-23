# Translating

Every text of the plugin can be translated: the PHP, and the app at `/data` and the settings screens in wp-admin. The text domain is `collections-dashboard`.

## For translators

Once the plugin is on WordPress.org, translate it at translate.wordpress.org. WordPress then installs the language packs by itself, in the site's or the user's language.

`languages/collections-dashboard.pot` lists every text, for translating outside WordPress.org. A JSON file in the same folder, named `collections-dashboard-{locale}-{anything}.json` in the format `wp i18n make-json` writes, is used too. WordPress.org's language packs win over it.

## For developers

In PHP, as in any plugin: `__( 'Save', 'collections-dashboard' )`.

In `src/`, the same functions, from `@wordpress/i18n`:

```tsx
import { __, _n, sprintf } from '@wordpress/i18n';

<Button>{__('Save', 'collections-dashboard')}</Button>
sprintf(/* translators: %s: a field */ __('Move %s up', 'collections-dashboard'), field.label)
sprintf(/* translators: %d: how many entries */ _n('%d entry', '%d entries', count, 'collections-dashboard'), count)
```

- Write the text domain in every call, as a string: the tools look for it.
- Never build a sentence from parts or with a template literal. Use `sprintf` with `%s`, or `%1$s` and `%2$s` when there are more, so translators can change the order.
- Put a `translators:` comment right before the call when the text has a placeholder.
- Call the functions directly. Don't pass `__` around as a value; the build refuses it.

### How the texts reach the app

1. **Build.** `scripts/wp-i18n.ts` turns each call into a call on WordPress's own `window.wp.i18n`, such as `wp.i18n.__( 'Save', 'collections-dashboard' )`. The minifier renames plain functions but not `.__`, so WordPress.org finds every text in the built files and makes language packs for them. Tests and Storybook use `@wordpress/i18n` itself, in English.
2. **Page.** `includes/Translations.php` reads every JSON file of the plugin in the language, merges them, and gives them to `wp.i18n` before the app starts. WordPress makes one JSON file per built file. The app's files have new names with every release (`build/chunks/`), and it loads as script modules, which WordPress does not translate yet. That is why all of them are read at once.

### The .pot file

```sh
npm run pot   # needs Docker (npm run env:start once)
```

`bin/make-pot.sh` turns `src/` into plain JavaScript with esbuild, because WP-CLI does not read TypeScript, and then has WP-CLI read it together with the PHP.

Run it only before a release, on the `release/<version>` branch (see [RELEASING.md](RELEASING.md)). Feature branches leave the file alone: CI stops a pull request from any other branch that changes it. Every branch that regenerated it made merge conflicts with the others, and the file only needs to be complete when a version ships.
