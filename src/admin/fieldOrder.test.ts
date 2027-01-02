import { describe, expect, it } from 'vitest';
import type { Place, SetupField } from './adminApi';
import { dropField, moveField, positionOf } from './fieldOrder';

const field = (id: string, place: Place = 'main'): SetupField => ({
  width: '',
  section: '',
  id,
  label: id,
  custom: '',
  name: id,
  source: 'Meta',
  type: 'text',
  readOnly: false,
  inForm: true,
  inList: false,
  listable: true,
  place,
  fixed: false,
  group: '',
  where: '',
});

const fields = [field('title'), field('price'), field('origin'), field('image', 'aside'), field('status', 'aside')];
const order = (list: SetupField[]) => list.map((each) => `${each.id}${each.place === 'aside' ? '*' : ''}`);

describe('moveField', () => {
  it('swaps a field with its neighbour', () => {
    expect(order(moveField(fields, 'price', 'up', true))).toEqual(['price', 'title', 'origin', 'image*', 'status*']);
    expect(order(moveField(fields, 'image', 'down', true))).toEqual(['title', 'price', 'origin', 'status*', 'image*']);
  });

  it('crosses into the other column at the edge', () => {
    expect(order(moveField(fields, 'origin', 'down', true))).toEqual(['title', 'price', 'origin*', 'image*', 'status*']);
    expect(order(moveField(fields, 'image', 'up', true))).toEqual(['title', 'price', 'origin', 'image', 'status*']);
  });

  it('stops at the very top and bottom', () => {
    expect(order(moveField(fields, 'title', 'up', true))).toEqual(order(fields));
    expect(order(moveField(fields, 'status', 'down', true))).toEqual(order(fields));
  });

  it('has no side column on a single entry', () => {
    const single = [field('a'), field('b')];
    expect(order(moveField(single, 'b', 'down', false))).toEqual(['a', 'b']);
  });
});

describe('dropField', () => {
  it('puts a field before or after another, in its column', () => {
    expect(order(dropField(fields, 'status', { id: 'price', after: false }))).toEqual(['title', 'status', 'price', 'origin', 'image*']);
    expect(order(dropField(fields, 'title', { id: 'image', after: true }))).toEqual(['price', 'origin', 'image*', 'title*', 'status*']);
  });

  it('puts a field first in a column', () => {
    expect(order(dropField(fields, 'price', { place: 'aside' }))).toEqual(['title', 'origin', 'price*', 'image*', 'status*']);
    expect(order(dropField([field('a', 'aside')], 'a', { place: 'main' }))).toEqual(['a']);
  });
});

it('says where a field is', () => {
  expect(positionOf(fields, 'status', { main: 'Form', aside: 'Side column', seo: 'SEO tab' })).toBe('status: Side column, 2 of 2');
});

describe('fields of a tab', () => {
  const withTab = [...fields, field('seo-title', 'seo'), field('seo-description', 'seo')];
  const places = (list: SetupField[]) => list.map((each) => `${each.id}:${each.place}`);

  it('move among each other, but not off the tab', () => {
    expect(places(moveField(withTab, 'seo-description', 'up', true)).slice(-2)).toEqual(['seo-description:seo', 'seo-title:seo']);
    expect(places(moveField(withTab, 'seo-title', 'up', true))).toEqual(places(withTab));
    expect(places(moveField(withTab, 'status', 'down', true))).toEqual(places(withTab));
  });

  it('cannot be dropped elsewhere, nor others onto the tab', () => {
    expect(places(dropField(withTab, 'seo-title', { place: 'main' }))).toEqual(places(withTab));
    expect(places(dropField(withTab, 'price', { id: 'seo-title', after: true }))).toEqual(places(withTab));
  });
});
