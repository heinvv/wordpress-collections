# Collections Dashboard

A WordPress plugin with a React app. How the code is divided and where a change belongs: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). Hooks and APIs for add-ons: [docs/DEVELOPERS.md](docs/DEVELOPERS.md).

## No comments in the code

Code says what it does through its names, not through comments. This holds for PHP, TypeScript, JavaScript, CSS and Astro, in the plugin, the tests, the examples and the website.

- Instead of a comment, give the variable, parameter, function, method, constant or test a longer name that says it: `$is_options_page = str_starts_with( $name, 'options:' )`, not `// options pages start with options:`.
- A condition or a number that needs explaining becomes a named variable, constant or small private method.
- A type that PHP cannot express goes in the name: `$admin_route_classes`, not `@param AdminRoutes[]`.
- Why a choice was made, and how to use something from an add-on, goes in `docs/`, not in the code. Hooks are documented in the reference in docs/DEVELOPERS.md, with the version they came in.
- Commented-out code is deleted.

Only comments that a tool reads are allowed:

- `/* translators: … */` before a text to translate (WordPress needs it)
- `phpcs:ignore`, `phpcs:disable` and `phpcs:enable`
- the plugin header (`Plugin Name: …`)
- `/// <reference …>`, `// @ts-expect-error`, `eslint-disable`, `prettier-ignore`, `/* @vite-ignore */` and `/* #__PURE__ */`

Two checks enforce it, and run in CI:

```sh
composer lint:comments     # PHP: bin/check-comments.php
npm run lint:comments      # TypeScript, JavaScript, CSS, Astro: scripts/check-comments.mjs
```

Both take file names to check only those. A Claude Code hook in `.claude/settings.json` runs them on every file Claude writes.

## Checks before a pull request

```sh
composer lint && composer test:unit
composer test:integration    # needs the Docker site: npm run env:start
npm run build && npm run test:unit
npm run lint:comments
```

Keep PHP 8.0-compatible (no `readonly`, enums, `true` as a type, `array_is_list`). Don't run plain `npx prettier --write`: there is no Prettier config, so it would switch to double quotes.
