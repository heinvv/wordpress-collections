# The website

The website of Collections Dashboard, built with [Astro](https://astro.build). Every page is plain HTML and CSS: no JavaScript, no cookies, and fonts from the website itself.

## Start

You need Node 22.23.4 or later. Run everything in this folder.

```sh
npm ci
npm run dev        # http://localhost:4321
npm run build      # writes the website to dist/
```

Build with the real address, so that the sitemap and the links in the page head are complete:

```sh
SITE_URL=https://example.com npm run build
```

`dist/` works on any host for static files.

## Where things are

| What | Where |
| --- | --- |
| Name, tagline, download address | `src/site.ts` |
| Homepage | `src/pages/index.astro` |
| The moving squares | `src/tidy.ts` (which square goes where), `src/components/TidySquares.astro` (the motion) |
| Colours and sizes | `src/styles/global.css` |
| Documentation and changelog | the plugin's own files, see below |
| Logos | `brand-source/` |

## Documentation and changelog

These are the plugin's own files: `docs/`, the screenshots in `.wordpress-org/`, and the changelog in `readme.txt`. Change them there. `npm run dev`, `build` and `check` turn them into pages first; while `npm run dev` is running, use `npm run docs` to see a change.

Which files become pages, and in which order, is in `scripts/docs.mjs`.

## Brand files

`npm run brand` makes everything in `public/brand/` from the SVGs in `brand-source/`, including the full kit.

The social card and the plugin directory banner are pictures of `brand-source/cards.html`. To change them: run `npx http-server .`, open that file, save a picture of each block under the same name in `public/brand/`, and run `npm run brand`.

## Checks

```sh
npm test           # the squares, the documentation and the changelog
npm run check      # types
npm run links      # after a build: every link, image and download exists, and no page has JavaScript
```
