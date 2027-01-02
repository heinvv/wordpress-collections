import { describe, expect, it } from 'vitest';
import { editableGroups, groupKeyOf, isSameMenu, savedGroups, ungrouped, withCollectionMoved, withGroupAdded, withGroupRemoved, withGroupRenamed, NO_GROUP } from './menuGroups';

const saved = [
  { label: 'Shop', collections: ['product'] },
  { label: 'Website', collections: ['page'] },
];

describe('menu groups in Setup', () => {
  it('moves a collection into a group, out of the group it was in', () => {
    const groups = editableGroups(saved);
    const moved = withCollectionMoved(groups, 'product', groups[1].key);
    expect(savedGroups(moved)).toEqual([
      { label: 'Shop', collections: [] },
      { label: 'Website', collections: ['page', 'product'] },
    ]);
  });

  it('takes a collection out of every group', () => {
    const groups = editableGroups(saved);
    const moved = withCollectionMoved(groups, 'page', NO_GROUP);
    expect(groupKeyOf(moved, 'page')).toBe(NO_GROUP);
    expect(ungrouped(moved, [{ name: 'page' }, { name: 'product' }, { name: 'post' }]).map((item) => item.name)).toEqual(['page', 'post']);
  });

  it('adds, renames and removes groups', () => {
    const added = withGroupAdded(editableGroups(saved), 'New group');
    const renamed = withGroupRenamed(added, added[2].key, ' Blog ');
    expect(savedGroups(renamed)[2]).toEqual({ label: 'Blog', collections: [] });
    expect(savedGroups(withGroupRemoved(renamed, renamed[0].key)).map((group) => group.label)).toEqual(['Website', 'Blog']);
  });

  it('knows when the menu differs from the saved one', () => {
    const groups = editableGroups(saved);
    expect(isSameMenu(groups, saved)).toBe(true);
    expect(isSameMenu(withGroupRenamed(groups, groups[0].key, 'Store'), saved)).toBe(false);
  });
});
