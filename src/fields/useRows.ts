import { useRef } from 'react';
import type { Values } from '../types';

let lastRowKey = 0;
const nextRowKey = (): number => {
  lastRowKey += 1;
  return lastRowKey;
};

export const useRows = (value: unknown, onChange: (value: unknown) => void) => {
  const rows = (value as Values[] | null) ?? [];
  const keys = useRef<number[]>([]);
  while (keys.current.length < rows.length) {
    keys.current.push(nextRowKey());
  }
  keys.current.length = rows.length;

  const apply = (nextRows: Values[], nextKeys: number[]) => {
    keys.current = nextKeys;
    onChange(nextRows.length > 0 ? nextRows : null);
  };

  return {
    rows: rows.map((row, index) => ({ row, key: keys.current[index] })),
    change: (index: number, row: Values) => onChange(rows.map((current, position) => (position === index ? row : current))),
    add: (row: Values): number => {
      const key = nextRowKey();
      apply([...rows, row], [...keys.current, key]);
      return key;
    },
    remove: (index: number) =>
      apply(
        rows.filter((_row, position) => position !== index),
        keys.current.filter((_key, position) => position !== index),
      ),
    move: (index: number, distance: -1 | 1) => {
      const nextRows = [...rows];
      const nextKeys = [...keys.current];
      [nextRows[index], nextRows[index + distance]] = [nextRows[index + distance], nextRows[index]];
      [nextKeys[index], nextKeys[index + distance]] = [nextKeys[index + distance], nextKeys[index]];
      apply(nextRows, nextKeys);
    },
  };
};
