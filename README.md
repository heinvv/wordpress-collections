# WordPress Collections

WordPress plugin. A content manager at `/data`, outside wp-admin, that detects post types, ACF fields, options pages, taxonomies and meta fields.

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

## Not editable yet

Google Map, clone (group display) and third-party ACF field types, block content, Elementor pages and structured meta are shown read-only, and kept as they are on save. ACF fields on terms and users are not shown.

## Design system

Tokens, type, components and conventions: [docs/DESIGN-SYSTEM.md](docs/DESIGN-SYSTEM.md). Values live in `src/design/tokens.ts`.
