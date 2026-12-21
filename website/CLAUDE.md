# The website

Astro makes the pages, React the interface. Everything becomes plain HTML while building: visitors get no JavaScript.

## Where things go

- `src/pages/*.astro`: load the content, pass it as plain values to one view. No markup of their own and no styling.
- `src/layouts/Base.astro`: the page head, the header and the footer.
- `src/views/*.tsx`: one per page.
- `src/components/*.tsx`: the parts that views are made of. They get plain values as props and use nothing from Astro, so that they work in Storybook.
- `src/lib`: content, addresses, search engines, `llms.txt` and share images.
- `src/site.ts`: name, links, and the title and description of every page. `src/brand.ts`: what the brand pages show.

## Styling

- All styling is in CSS files. No `<style>` in a page, no `style` in a component, no CSS in JavaScript.
- A component has its own file next to it: `Header.tsx` imports `Header.css`.
- Class names start with the name of the component: `.site-header`, `.site-header__menu`. A variant gets two dashes: `.button--quiet`.
- Colours and fonts are variables in `src/styles/tokens.css`. How plain HTML looks is in `base.css`, classes for every component are in `shared.css`.
- The layers `base` and `shared` make sure that a component always wins, whatever the order of the files.
- Native CSS nesting is enough so far. Add SCSS only when it makes a file clearly simpler.
- Does a value come from data, such as the place of a square or the colour of a swatch? Pass it as a CSS variable with `variables()` from `src/lib/variables.ts`. This is the only use of `style`.
- `src/lib/share-image.ts` draws a picture and has no stylesheet, so its styling is in the code.

## Stories

- Every component and view has a story next to it: `Header.stories.tsx`. `npm test` fails when one is missing.
- A story is also a test. It must render without accessibility problems, and `play` checks what matters, such as where a link goes.
- Example content that stories share is in `src/stories/examples.ts`.

## Rules

- The design is approved. Don't change how a page looks unless that is the task.
- The logo never stands on navy: it always has a white background.
- No JavaScript in the browser. If a page really needs it, add that page to the list in `scripts/check-speed.mjs`.
- Texts in the documentation and the changelog come from the plugin's own files. Change them there.
- Before a pull request: `npm test`, `npm run test:stories`, `npm run check`, `npm run build`, `npm run links` and `npm run speed`.
