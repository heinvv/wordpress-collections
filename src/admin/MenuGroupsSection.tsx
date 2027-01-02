import AddIcon from '@mui/icons-material/AddOutlined';
import DeleteIcon from '@mui/icons-material/DeleteOutlineOutlined';
import Button from '@mui/material/Button';
import Chip from '@mui/material/Chip';
import IconButton from '@mui/material/IconButton';
import ListSubheader from '@mui/material/ListSubheader';
import Menu from '@mui/material/Menu';
import MenuItem from '@mui/material/MenuItem';
import TextField from '@mui/material/TextField';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState, type DragEvent } from 'react';
import { useMessages } from '../components/Messages';
import type { MenuGroupSetting } from '../types';
import { adminRequest, useAdminChange, type SetupItem, type Told } from './adminApi';
import { AdminSection } from './AdminLayout';
import { editableGroups, groupKeyOf, isSameMenu, savedGroups, ungrouped, withCollectionMoved, withGroupAdded, withGroupRemoved, withGroupRenamed, NO_GROUP, type EditedMenuGroup } from './menuGroups';
import { EmptyGroup, FixedGroupName, GroupBox, GroupBoxes, GroupCollections, GroupTop, MenuActions } from './MenuGroupsSection.styles';

type GroupKey = string | typeof NO_GROUP;

const NO_GROUP_TARGET = 'no-group';

const groupNameOrFallback = (group: EditedMenuGroup) => group.label.trim() || __('Group without a name', 'collections-dashboard');

export const MenuGroupsSection = ({ menu, items }: { menu: MenuGroupSetting[]; items: SetupItem[] }) => {
  const { tell, tellProblem } = useMessages();
  const collections = items.filter((item) => !item.single);
  const [groups, setGroups] = useState(() => editableGroups(menu));
  const [dragged, setDragged] = useState<string | null>(null);
  const [dropTarget, setDropTarget] = useState<string | null>(null);
  const [moving, setMoving] = useState<{ name: string; anchor: HTMLElement } | null>(null);
  const savedMenu = JSON.stringify(menu);
  useEffect(() => setGroups(editableGroups(JSON.parse(savedMenu) as MenuGroupSetting[])), [savedMenu]);
  const save = useAdminChange((next: MenuGroupSetting[]) => adminRequest<Told & { menu: MenuGroupSetting[] }>('PUT', '/admin/menu', { groups: next }));

  const hasChanges = !isSameMenu(groups, menu);
  const hasGroupWithoutName = groups.some((group) => group.label.trim() === '');
  const labelOf = (name: string) => {
    const item = collections.find((collection) => collection.name === name);
    if (!item) {
      return name;
    }
    return item.enabled ? item.label : sprintf(/* translators: %s: a collection that is switched off */ __('%s (off)', 'collections-dashboard'), item.label);
  };
  const move = (name: string, to: GroupKey) => setGroups((current) => withCollectionMoved(current, name, to));
  const store = () => save.mutate(savedGroups(groups), { onSuccess: (answer) => (setGroups(editableGroups(answer.menu)), tell(answer.message)), onError: tellProblem });

  const dropZone = (target: GroupKey) => {
    const targetName = target ?? NO_GROUP_TARGET;
    return {
      isDropTarget: dragged !== null && dropTarget === targetName,
      onDragOver: (event: DragEvent) => {
        if (dragged) {
          event.preventDefault();
          setDropTarget(targetName);
        }
      },
      onDrop: (event: DragEvent) => {
        event.preventDefault();
        if (dragged) {
          move(dragged, target);
        }
        setDragged(null);
        setDropTarget(null);
      },
    };
  };

  const collectionChip = (name: string) => (
    <li key={name}>
      <Chip
        label={labelOf(name)}
        size="small"
        variant="outlined"
        draggable
        onDragStart={(event: DragEvent) => {
          event.dataTransfer.effectAllowed = 'move';
          event.dataTransfer.setData('text/plain', name);
          setDragged(name);
        }}
        onDragEnd={() => (setDragged(null), setDropTarget(null))}
        onClick={(event) => setMoving({ name, anchor: event.currentTarget })}
        aria-haspopup="menu"
        aria-label={sprintf(/* translators: %s: a collection */ __('Move %s to another group', 'collections-dashboard'), labelOf(name))}
      />
    </li>
  );

  const collectionList = (names: string[]) => (
    <GroupCollections>{names.length > 0 ? names.map(collectionChip) : <EmptyGroup>{__('Drag collections here.', 'collections-dashboard')}</EmptyGroup>}</GroupCollections>
  );
  const movingFrom = moving ? groupKeyOf(groups, moving.name) : NO_GROUP;
  const moveTo = (to: GroupKey) => (moving && move(moving.name, to), setMoving(null));

  return (
    <AdminSection
      title={__('Menu', 'collections-dashboard')}
      labelId="wpc-menu"
      text={__('Put collections in groups of your own, such as Shop or Website. Collections without a group stay under Collections.', 'collections-dashboard')}
    >
      <GroupBoxes>
        {groups.map((group, index) => (
          <GroupBox key={group.key} role="group" aria-label={groupNameOrFallback(group)} {...dropZone(group.key)}>
            <GroupTop>
              <TextField
                size="small"
                fullWidth
                label={sprintf(/* translators: %d: the number of the group in the menu */ __('Name of group %d', 'collections-dashboard'), index + 1)}
                value={group.label}
                error={group.label.trim() === ''}
                helperText={group.label.trim() === '' ? __('Give the group a name.', 'collections-dashboard') : undefined}
                onChange={(event) => setGroups((current) => withGroupRenamed(current, group.key, event.target.value))}
              />
              <IconButton
                aria-label={sprintf(/* translators: %s: a group in the menu */ __('Remove group %s', 'collections-dashboard'), groupNameOrFallback(group))}
                onClick={() => setGroups((current) => withGroupRemoved(current, group.key))}
              >
                <DeleteIcon fontSize="small" />
              </IconButton>
            </GroupTop>
            {collectionList(group.collections.filter((name) => collections.some((item) => item.name === name)))}
          </GroupBox>
        ))}
        <GroupBox role="group" aria-label={__('Collections', 'collections-dashboard')} {...dropZone(NO_GROUP)}>
          <FixedGroupName>{__('Collections', 'collections-dashboard')}</FixedGroupName>
          {collectionList(ungrouped(groups, collections).map((item) => item.name))}
        </GroupBox>
      </GroupBoxes>
      <MenuActions>
        <Button variant="outlined" startIcon={<AddIcon />} onClick={() => setGroups((current) => withGroupAdded(current, ''))}>
          {__('Add group', 'collections-dashboard')}
        </Button>
        <Button variant="contained" onClick={store} disabled={save.isPending || !hasChanges || hasGroupWithoutName}>
          {__('Save menu', 'collections-dashboard')}
        </Button>
      </MenuActions>
      <Menu anchorEl={moving?.anchor} open={moving !== null} onClose={() => setMoving(null)}>
        <ListSubheader>{moving ? sprintf(/* translators: %s: a collection */ __('Move %s to', 'collections-dashboard'), labelOf(moving.name)) : ''}</ListSubheader>
        {groups.map((group) => (
          <MenuItem key={group.key} selected={movingFrom === group.key} onClick={() => moveTo(group.key)}>
            {groupNameOrFallback(group)}
          </MenuItem>
        ))}
        <MenuItem selected={movingFrom === NO_GROUP} onClick={() => moveTo(NO_GROUP)}>
          {__('Collections', 'collections-dashboard')}
        </MenuItem>
      </Menu>
    </AdminSection>
  );
};
