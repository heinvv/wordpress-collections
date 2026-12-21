import { describe, expect, it } from 'vitest';
import { makeField } from '../fields/fixtures';
import { groupIntoSections, isAsideField } from './itemFields';

const titles = (...fields: Parameters<typeof groupIntoSections>[0]) => groupIntoSections(fields).map((section) => [section.title, section.fields.length]);

describe('groupIntoSections', () => {
  it('names the ACF groups only when there are several', () => {
    const details = makeField({ type: 'text', name: 'a', group: 'Details' });
    const contact = makeField({ type: 'text', name: 'b', group: 'Contact' });
    expect(titles(details, { ...details, id: 'acf:c' })).toEqual([['', 2]]);
    expect(titles(details, contact, { ...details, id: 'acf:c' })).toEqual([
      ['Details', 2],
      ['Contact', 1],
    ]);
  });

  it('puts loose meta fields together, unless a site gave them a section', () => {
    const meta = makeField({ type: 'text', source: 'meta' });
    expect(titles(meta, { ...meta, id: 'meta:b', section: 'Location' })).toEqual([
      ['Other fields', 1],
      ['Location', 1],
    ]);
  });
});

describe('isAsideField', () => {
  it('puts the status, featured image and terms beside the form', () => {
    expect(isAsideField(makeField({ type: 'select', id: 'core:post_status', source: 'wordpress' }))).toBe(true);
    expect(isAsideField(makeField({ type: 'terms', source: 'taxonomy' }))).toBe(true);
    expect(isAsideField(makeField({ type: 'text' }))).toBe(false);
  });

  it('follows the place a site chose', () => {
    expect(isAsideField(makeField({ type: 'text', placement: 'aside' }))).toBe(true);
    expect(isAsideField(makeField({ type: 'terms', source: 'taxonomy', placement: 'main' }))).toBe(false);
  });
});
