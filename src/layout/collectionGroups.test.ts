import { describe, expect, it } from 'vitest';
import { collectionGroupsOf } from './collectionGroups';
import type { CollectionSummary } from '../types';

const collection = (name: string): CollectionSummary => ({ name, label: name, singular: name, enabled: true, count: 0 });
const collections = [collection('post'), collection('page'), collection('product')];

describe('collectionGroupsOf', () => {
  it('keeps every collection in one group when there are no groups of your own', () => {
    expect(collectionGroupsOf({ collections, menu: [] }).map((group) => [group.name, group.collections.map((item) => item.name)])).toEqual([['collections', ['post', 'page', 'product']]]);
  });

  it('puts your own groups first and the rest under Collections', () => {
    const groups = collectionGroupsOf({ collections, menu: [{ label: 'Shop', collections: ['product'] }] });
    expect(groups.map((group) => [group.label, group.collections.map((item) => item.name)])).toEqual([
      ['Shop', ['product']],
      ['Collections', ['post', 'page']],
    ]);
  });

  it('leaves out the collections the person cannot see, and groups that end up empty', () => {
    const groups = collectionGroupsOf({
      collections: [collection('post')],
      menu: [
        { label: 'Shop', collections: ['product'] },
        { label: 'Website', collections: ['post'] },
      ],
    });
    expect(groups.map((group) => group.label)).toEqual(['Website']);
  });

  it('shows a collection once, in the first group that has it', () => {
    const groups = collectionGroupsOf({
      collections,
      menu: [
        { label: 'One', collections: ['post'] },
        { label: 'Two', collections: ['post', 'page'] },
      ],
    });
    expect(groups.map((group) => group.collections.map((item) => item.name))).toEqual([['post'], ['page'], ['product']]);
  });
});
