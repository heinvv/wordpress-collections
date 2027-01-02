import type { MenuGroupSetting } from '../types';

export interface EditedMenuGroup extends MenuGroupSetting {
  key: string;
}

export const NO_GROUP = null;

let lastKey = 0;
const nextKey = () => `group-${(lastKey += 1)}`;

export const editableGroups = (groups: MenuGroupSetting[]): EditedMenuGroup[] => groups.map((group) => ({ ...group, key: nextKey() }));

export const savedGroups = (groups: EditedMenuGroup[]): MenuGroupSetting[] => groups.map(({ label, collections }) => ({ label: label.trim(), collections }));

export const withGroupAdded = (groups: EditedMenuGroup[], label: string): EditedMenuGroup[] => [...groups, { key: nextKey(), label, collections: [] }];

export const withGroupRemoved = (groups: EditedMenuGroup[], key: string): EditedMenuGroup[] => groups.filter((group) => group.key !== key);

export const withGroupRenamed = (groups: EditedMenuGroup[], key: string, label: string): EditedMenuGroup[] => groups.map((group) => (group.key === key ? { ...group, label } : group));

export const withCollectionMoved = (groups: EditedMenuGroup[], collection: string, toGroupKey: string | typeof NO_GROUP): EditedMenuGroup[] =>
  groups.map((group) => {
    const others = group.collections.filter((name) => name !== collection);
    return group.key === toGroupKey ? { ...group, collections: [...others, collection] } : { ...group, collections: others };
  });

export const groupKeyOf = (groups: EditedMenuGroup[], collection: string): string | typeof NO_GROUP => groups.find((group) => group.collections.includes(collection))?.key ?? NO_GROUP;

export const ungrouped = <Item extends { name: string }>(groups: EditedMenuGroup[], items: Item[]): Item[] => items.filter((item) => groupKeyOf(groups, item.name) === NO_GROUP);

export const isSameMenu = (groups: EditedMenuGroup[], saved: MenuGroupSetting[]) => JSON.stringify(savedGroups(groups)) === JSON.stringify(saved);
