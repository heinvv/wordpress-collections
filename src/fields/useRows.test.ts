import { act, renderHook } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { useRows } from './useRows';

const setup = (rows: Record<string, unknown>[] | null) => {
  const onChange = vi.fn();
  const hook = renderHook(({ value }) => useRows(value, onChange), { initialProps: { value: rows as unknown } });
  return { onChange, hook };
};

describe('useRows', () => {
  it('gives each row a stable key', () => {
    const { hook } = setup([{ a: 1 }, { a: 2 }]);
    const keys = hook.result.current.rows.map((row) => row.key);
    hook.rerender({ value: [{ a: 1 }, { a: 3 }] });
    expect(hook.result.current.rows.map((row) => row.key)).toEqual(keys);
  });

  it('adds, changes and removes rows', () => {
    const { hook, onChange } = setup([{ a: 1 }]);
    act(() => void hook.result.current.add({ a: 2 }));
    expect(onChange).toHaveBeenLastCalledWith([{ a: 1 }, { a: 2 }]);
    act(() => hook.result.current.change(0, { a: 9 }));
    expect(onChange).toHaveBeenLastCalledWith([{ a: 9 }]);
    act(() => hook.result.current.remove(0));
    expect(onChange).toHaveBeenLastCalledWith(null);
  });

  it('moves a row with its key, so open rows stay open', () => {
    const { hook, onChange } = setup([{ a: 1 }, { a: 2 }]);
    const [first, second] = hook.result.current.rows.map((row) => row.key);
    act(() => hook.result.current.move(0, 1));
    expect(onChange).toHaveBeenLastCalledWith([{ a: 2 }, { a: 1 }]);
    hook.rerender({ value: [{ a: 2 }, { a: 1 }] });
    expect(hook.result.current.rows.map((row) => row.key)).toEqual([second, first]);
  });
});
