import { compile, middleware, serialize, stringify } from 'stylis';
import { expect, it } from 'vitest';
import { scopeToPage } from './scopedStyles';

const scoped = (css: string) => serialize(compile(css), middleware([scopeToPage, stringify]));

it('puts the page class in front of component styles', () => {
  expect(scoped('.css-1 input{padding:0}')).toBe('.wpcollections-admin-page .css-1 input{padding:0;}');
  expect(scoped('@media (max-width:600px){.css-2{gap:0}}')).toBe('@media (max-width:600px){.wpcollections-admin-page .css-2{gap:0;}}');
});

it('leaves the theme variables and keyframes alone', () => {
  expect(scoped(':root{--wpc-ink:#000}')).toBe(':root{--wpc-ink:#000;}');
  expect(scoped('[data-color-scheme="dark"]{--wpc-ink:#fff}')).toBe('[data-color-scheme="dark"]{--wpc-ink:#fff;}');
  expect(scoped('@keyframes spin{0%{opacity:0}100%{opacity:1}}')).toBe('@keyframes spin{0%{opacity:0;}100%{opacity:1;}}');
});
