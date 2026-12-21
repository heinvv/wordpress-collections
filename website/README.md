# The website

The website of Collections Dashboard, built with [Astro](https://astro.build) and React. Every page is plain HTML and CSS: no JavaScript, no cookies, and fonts from the website itself.

## Start

You need Node 22.23.4 or later. Run everything in this folder.

```sh
npm ci
npm run dev        # http://localhost:4321
npm run build      # writes the website to dist/
```

Build with the real address, so that the sitemap, the share images and the links for search engines are complete:

```sh
SITE_URL=https://example.com npm run build
```

`dist/` works on any host for static files.

## Where things are

| What | Where |
| --- | --- |
| Name, tagline, download address | `src/site.ts` |
| Title and description of the other pages | `src/site.ts`; for documentation: `scripts/docs.mjs` |
| One view per page | `src/views/` |
| The parts of a view, each with its own CSS file | `src/components/` |
| The moving squares | `src/tidy.ts` (which square goes where), `src/components/TidySquares.css` (the motion) |
| Colours, fonts and shared styles | `src/styles/` |
| Documentation and changelog | the plugin's own files, see below |
| Logos | `brand-source/` |

The conventions are in [CLAUDE.md](CLAUDE.md).

## Storybook

Every component and view, with its variants, on http://localhost:6007:

```sh
npm run storybook
```

This Storybook is separate from the plugin's, because the website has its own look. The first time you run the story tests, install their browser: `npx playwright install chromium`.

## Documentation and changelog

These are the plugin's own files: `docs/`, the screenshots in `.wordpress-org/`, and the changelog in `readme.txt`. Change them there. `npm run dev`, `build` and `check` turn them into pages first; while `npm run dev` is running, use `npm run docs` to see a change.

Which files become pages, and in which order, is in `scripts/docs.mjs`.

## Search engines and AI assistants

All of this is made during the build, so there is nothing to keep up to date:

| What | Made in |
| --- | --- |
| Structured data: the plugin, the website, each documentation page | `src/lib/structured-data.ts` |
| `/llms.txt` and `/llms-full.txt`: the website as Markdown | `src/lib/llms.ts` |
| A share image per page, at `/share/<page>.jpg` | `src/lib/share-image.ts` |
| `/robots.txt` and the sitemap | `src/pages/robots.txt.ts`, `astro.config.mjs` |

Renamed a page? Add a line to `public/_redirects`, so that old links keep working. That file works on Cloudflare and Netlify; another host may need its own version.

## Brand files

`npm run brand` makes everything in `public/brand/` from the SVGs in `brand-source/`, including the full kit.

The social card and the plugin directory banner are pictures of `brand-source/cards.html`. To change them: run `npx http-server .`, open that file, save a picture of each block under the same name in `public/brand/`, and run `npm run brand`.

## Checks

| Command | What it checks |
| --- | --- |
| `npm test` | The squares, the documentation, the changelog and `llms.txt`. Styling is only in CSS files, and every component has a story. |
| `npm run test:stories` | Every story: it renders, its links are right, and it has no accessibility problems. |
| `npm run check` | Types. |
| `npm run links` | After a build, with the same `SITE_URL`: every link, image and download exists, and every page is complete for search engines. |
| `npm run speed` | After a build: no page has JavaScript, and no page or picture is too heavy. |
