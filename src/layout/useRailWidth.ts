import { useState } from 'react';

const railWidthStorageKey = 'collections-dashboard-rail';

const storedNarrowness = () => {
  try {
    return window.localStorage.getItem(railWidthStorageKey) !== 'wide';
  } catch {
    return true;
  }
};

const rememberNarrowness = (isNarrow: boolean) => {
  try {
    window.localStorage.setItem(railWidthStorageKey, isNarrow ? 'narrow' : 'wide');
    return true;
  } catch {
    return false;
  }
};

export const useRailWidth = () => {
  const [isNarrow, setIsNarrow] = useState(storedNarrowness);
  const toggle = () => {
    rememberNarrowness(!isNarrow);
    setIsNarrow(!isNarrow);
  };
  return { isNarrow, toggle };
};
