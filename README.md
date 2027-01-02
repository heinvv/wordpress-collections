# Collections Dashboard

WordPress plugin. A content manager at `/data`, outside wp-admin, that detects post types, ACF fields, options pages, taxonomies and meta fields.

## Guide

What the plugin does, one screen at a time, with screenshots: [docs/GUIDE.md](docs/GUIDE.md). The same screenshots are on the wordpress.org plugin page (`.wordpress-org/`).

## Identity

What the plugin stands for, and how it should look and sound: [docs/IDENTITY.md](docs/IDENTITY.md).

## Structure

| Path | What |
|---|---|
| `includes/FieldDetector.php` | Finds collections and fields, guesses the type of loose meta |
| `includes/FieldValues.php` | Reads, cleans, validates and writes one field |
| `includes/Entries.php`, `includes/Entries/` | Lists, saves, publishes, one class per task; saved changes wait in `_wpcollections_staged` |
| `includes/Sources/`, `includes/FieldTypes/` | Where fields come from (WordPress, taxonomies, ACF, Meta Box, Pods, WooCommerce, SEO plugins, loose meta), and what a value of each type may be |
| `includes/Role.php`, `Roles.php`, `Access.php`, `People.php`, `Permissions.php` | The role, which roles use the app, the lock-out, giving access and per-entry checks |
| `includes/Screen.php` | The address of the app |
| `includes/SignInPage.php` | The sign-in page (`src/sign-in`); its form posts to wp-login.php |
| `includes/RestController.php`, `includes/Http/` | `collections-dashboard/v1`, the only door to the data, one class per area |
| `includes/WooCommerce.php` | Prices, stock and SKUs of products, through WooCommerce's own product API |
| `includes/FieldCustomizer.php`, `includes/Slots.php` | What sites and agencies change: field labels, widths and controls; content in the sidebar, header and footer |
| `includes/Abilities.php` | The same work as WordPress abilities, for AI assistants and automations |
| `includes/AppearanceAbilities.php` | The appearance as WordPress abilities: settings, custom CSS and templates |
| `includes/AdminMenu.php`, `AdminScreen.php`, `SetupAdmin.php`, `AppearanceAdmin.php`, `SetupGuide.php`, `Settings.php` | The Collections menu in wp-admin, its settings screens, the setup guide and the stored settings |
| `includes/Appearance.php`, `SlotContent.php` | The stored look, the sign-in page's settings and the content of the places in the app |
| `src/` | React, TypeScript and MUI; styles in `.styles.ts` files. `src/admin/` holds the settings screens in wp-admin (Setup, Appearance, Sign-in page, Permissions and the setup guide), with the app's theme and parts |
| `website/` | The plugin's website, in Astro. Not part of the plugin zip |

How these parts work together, and where a change belongs: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Develop

```sh
npm install
npm run dev     # rebuild on every change
npm run build
npm run zip     # dist/collections-dashboard-<version>.zip, ready to install on a site
npm run pot     # languages/collections-dashboard.pot, every text to translate: only on a release/ branch
```

The built app (`build/`) is not kept in git, so pull requests never conflict over it. Build it before using the plugin from a clone; `npm run env:start` does that for the local site. Install on a real site from the zip. Releasing to WordPress.org and GitHub: [docs/RELEASING.md](docs/RELEASING.md).

## Local site

Needs Docker.

```sh
npm run env:start   # WordPress with ACF, WooCommerce, Meta Box, Pods, Elementor and this plugin, set up the first time
npm run env:stop
npm run env:reset   # start over with an empty site
npm run wp -- user list
```

| | |
|---|---|
| Site | http://localhost:8891 (`admin` / `admin`) |
| App | http://localhost:8891/data |
| Mail | http://localhost:8892, every email the site sends |

Checks that run against the site live in `docker/checks/`, for example `npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/post-meta.php`. Fixtures that register test content are the `fixture-*.php` files in `docker/mu-plugins/`.

Yoast SEO, Rank Math and All in One SEO are installed but not active: turn one on to try the SEO tab.

There is a user per role to test access with: `editor`, `author`, `contributor`, `subscriber` and `data_manager`, each with its own name as the password. ACF Pro needs a license: put its zip in `docker/plugins/` and run `npm run env:start` again.

Without a license, test the Pro field types with Secure Custom Fields, the free fork that includes them:

```sh
npm run wp -- plugin install secure-custom-fields
npm run wp -- plugin deactivate advanced-custom-fields
npm run wp -- plugin activate secure-custom-fields
```

The *Field tests* post type (from `docker/mu-plugins/fixture-acf-*.php`) has every field type, and `docker/checks/acf-fields.php` and `docker/checks/acf-pro-fields.php` check them: `npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/acf-pro-fields.php`.

Meta Box and Pods are installed too. Meta Box fields are on *Pages* (from `docker/mu-plugins/fixture-meta-box.php`, checked by `docker/checks/meta-box.php`), Pods fields on *Posts* (from `docker/mu-plugins/fixture-pods.php`, checked by `docker/checks/pods.php`).

## Website

The plugin's website is in `website/`, with its own packages. Its documentation, screenshots and changelog come from `docs/`, `.wordpress-org/` and `readme.txt`.

```sh
npm --prefix website ci   # the first time
npm run website           # http://localhost:4321
```

More in [website/README.md](website/README.md).

## Not editable yet

Google Map, icon picker, nav menu and third-party ACF field types, block content, Elementor pages and structured meta are shown read-only, and kept as they are on save. ACF fields on terms and users are not shown.

## Extend

Hooks and APIs for sites, agencies and other plugins. Start with [docs/DEVELOPERS.md](docs/DEVELOPERS.md): what you can extend, a whole add-on to copy ([examples/star-rating](examples/star-rating)), one that uses nearly every hook ([examples/showcase](examples/showcase)), a snippet for each common task, and every hook.

- [docs/COLLECTIONS.md](docs/COLLECTIONS.md): which post types are collections, and fields with a source of your own.
- [docs/FIELD-UI.md](docs/FIELD-UI.md): change the label, width, place and control of chosen fields.
- [docs/SLOTS.md](docs/SLOTS.md): your own content in the sidebar, header and footer.
- [docs/ABILITIES.md](docs/ABILITIES.md): the WordPress abilities for AI assistants and automations.
- [docs/TRANSLATING.md](docs/TRANSLATING.md): translating the plugin, and texts in the app's code.

## Design system

Tokens, type, components and conventions: [docs/DESIGN-SYSTEM.md](docs/DESIGN-SYSTEM.md). Values live in `src/design/tokens.ts`.

## Tests

```sh
npm test                 # all tests, watching for changes
npm run test:unit        # unit tests in jsdom: logic, hooks and single components (*.test.ts, *.test.tsx)
npm run test:coverage    # unit tests with a coverage report in coverage/
npm run test:stories     # every story as a test in headless Chromium: renders, play functions, accessibility
```

PHP tests: `composer run test:unit` runs on your machine, `composer run test:integration` runs in the Docker site (start it first). What each suite covers: [tests/README.md](tests/README.md). Run `npm run build` before pushing: it also checks the TypeScript, including the test and Storybook setup.

`composer run lint` checks the PHP against the WordPress coding standard and PHP 8.0 ([phpcs.xml.dist](phpcs.xml.dist)).

GitHub Actions runs all of this on every pull request and every push to main ([.github/workflows/ci.yml](.github/workflows/ci.yml)): the build, unit tests and story tests, the coding standard and PHP unit tests, and the integration tests in the same Docker site, with ACF and WooCommerce.

Unit tests sit next to the code they test and use Vitest with Testing Library: find elements by role and label, act with `user-event`, and mock `fetch` with `vi.stubGlobal`. `renderWithApp()` in `src/test/render.tsx` adds the theme and a query client. Field data comes from `makeField()` in `src/fields/fixtures.ts`.

## Storybook

```sh
npm run storybook        # the design system and components at http://localhost:6006
npm run storybook:build  # a static Storybook in storybook-static/
```

Stories sit next to their component as `*.stories.tsx`; the design system pages are `src/design/*.mdx`. The first `test:stories` run may ask for `npx playwright install chromium`. How to write a story: the Introduction page in Storybook.
