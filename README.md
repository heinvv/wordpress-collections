# WordPress Collections

WordPress plugin. A content manager at `/data`, outside wp-admin, that detects post types, ACF fields, options pages, taxonomies and meta fields.

## Identity

What the plugin stands for, and how it should look and sound: [docs/IDENTITY.md](docs/IDENTITY.md).

## Structure

| Path | What |
|---|---|
| `includes/FieldDetector.php` | Finds collections and fields, guesses the type of loose meta |
| `includes/FieldValues.php` | Reads, cleans, validates and writes one field |
| `includes/Entries.php` | Lists, saves, publishes; saved changes wait in `_wpcollections_staged` |
| `includes/Role.php`, `Access.php`, `People.php` | The role, the lock-out and giving access |
| `includes/Screen.php`, `SignIn.php` | The address, and signing in without wp-login.php |
| `includes/RestController.php` | `wordpress-collections/v1`, the only door to the data |
| `src/` | React, TypeScript and MUI; styles in `.styles.ts` files |

## Develop

```sh
npm install
npm run dev
npm run build
```

## Local site

Needs Docker.

```sh
npm run env:start   # WordPress + ACF + this plugin, set up the first time
npm run env:stop
npm run env:reset   # start over with an empty site
npm run wp -- user list
```

| | |
|---|---|
| Site | http://localhost:8891 (`admin` / `admin`) |
| App | http://localhost:8891/data |
| Mail | http://localhost:8892, every email the site sends |

There is a user per role to test access with: `editor`, `author`, `contributor`, `subscriber` and `data_manager`, each with its own name as the password. ACF Pro needs a license: put its zip in `docker/plugins/` and run `npm run env:start` again.

## Not editable yet

Google Map, clone (group display) and third-party ACF field types, block content, Elementor pages and structured meta are shown read-only, and kept as they are on save. ACF fields on terms and users are not shown.

## Design system

Tokens, type, components and conventions: [docs/DESIGN-SYSTEM.md](docs/DESIGN-SYSTEM.md). Values live in `src/design/tokens.ts`.

## Tests

```sh
npm test                 # all tests, watching for changes
npm run test:unit        # unit tests in jsdom: logic, hooks and single components (*.test.ts, *.test.tsx)
npm run test:coverage    # unit tests with a coverage report in coverage/
npm run test:stories     # every story as a test in headless Chromium: renders, play functions, accessibility
```

Unit tests sit next to the code they test and use Vitest with Testing Library: find elements by role and label, act with `user-event`, and mock `fetch` with `vi.stubGlobal`. `renderWithApp()` in `src/test/render.tsx` adds the theme and a query client. Field data comes from `makeField()` in `src/fields/fixtures.ts`.

## Storybook

```sh
npm run storybook        # the design system and components at http://localhost:6006
npm run storybook:build  # a static Storybook in storybook-static/
```

Stories sit next to their component as `*.stories.tsx`; the design system pages are `src/design/*.mdx`. The first `test:stories` run may ask for `npx playwright install chromium`. How to write a story: the Introduction page in Storybook.
