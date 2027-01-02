import { __ } from '@wordpress/i18n';
import type { CollectionSummary, StartData } from '../types';

export interface CollectionGroup {
  name: string;
  label: string;
  collections: CollectionSummary[];
}

export const collectionGroupsOf = (start: Pick<StartData, 'collections' | 'menu'>): CollectionGroup[] => {
  const byName = new Map(start.collections.map((collection) => [collection.name, collection]));
  const placed = new Set<string>();
  const ownGroups = (start.menu ?? []).map((group, index) => ({
    name: `own-${index}`,
    label: group.label,
    collections: group.collections.flatMap((name) => {
      const collection = byName.get(name);
      if (!collection || placed.has(name)) {
        return [];
      }
      placed.add(name);
      return [collection];
    }),
  }));
  const rest = { name: 'collections', label: __('Collections', 'collections-dashboard'), collections: start.collections.filter((collection) => !placed.has(collection.name)) };
  return [...ownGroups, rest].filter((group) => group.collections.length > 0);
};
