import { useState } from 'react';

const closedGroupsStorageKey = 'collections-dashboard-closed-groups';

const storedClosedGroups = (): string[] => {
  try {
    const stored: unknown = JSON.parse(window.localStorage.getItem(closedGroupsStorageKey) ?? '[]');
    return Array.isArray(stored) ? stored.filter((group): group is string => typeof group === 'string') : [];
  } catch {
    return [];
  }
};

const rememberClosedGroups = (groups: string[]) => {
  try {
    window.localStorage.setItem(closedGroupsStorageKey, JSON.stringify(groups));
    return true;
  } catch {
    return false;
  }
};

export const useClosedGroups = () => {
  const [closedGroups, setClosedGroups] = useState(storedClosedGroups);
  const toggle = (group: string) => {
    const next = closedGroups.includes(group) ? closedGroups.filter((closed) => closed !== group) : [...closedGroups, group];
    rememberClosedGroups(next);
    setClosedGroups(next);
  };
  return { isClosed: (group: string) => closedGroups.includes(group), toggle };
};
