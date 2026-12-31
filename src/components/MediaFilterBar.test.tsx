import { screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import type { MediaFilters } from '../queries';
import { renderWithApp } from '../test/render';
import { MediaFilterBar } from './MediaFilterBar';

const noFilters: MediaFilters = { kind: 'all', search: 'dog' };
const folders = [
  { id: 4, name: 'Events', parent: 0, depth: 0 },
  { id: 9, name: 'Posters', parent: 4, depth: 1 },
];

const renderBar = (filters: MediaFilters = noFilters, withFolders = false) => {
  const onChange = vi.fn();
  const rendered = renderWithApp(<MediaFilterBar filters={filters} months={['2026-11', '2026-12']} folders={withFolders ? folders : undefined} onChange={onChange} />);
  return { onChange, ...rendered };
};

const pick = async (user: ReturnType<typeof renderBar>['user'], label: string, option: string) => {
  await user.click(screen.getByRole('combobox', { name: label }));
  await user.click(within(screen.getByRole('listbox')).getByRole('option', { name: option }));
};

describe('MediaFilterBar', () => {
  it('filters by type, keeping the other filters', async () => {
    const { user, onChange } = renderBar();
    await pick(user, 'Type', 'Videos');
    expect(onChange).toHaveBeenCalledWith({ kind: 'video', search: 'dog' });
  });

  it('filters by month, or by all dates again', async () => {
    const { user, onChange } = renderBar({ ...noFilters, month: '2026-12' });
    expect(screen.getByRole('combobox', { name: 'Date' })).toHaveTextContent('December 2026');
    await pick(user, 'Date', 'November 2026');
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, month: '2026-11' });
    await pick(user, 'Date', 'All dates');
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, month: '' });
  });

  it('switches the files not uploaded to an entry, and those uploaded by me, on and off', async () => {
    const { user, onChange } = renderBar({ ...noFilters, mine: true });
    const unattached = screen.getByRole('button', { name: 'Not uploaded to an entry' });
    const mine = screen.getByRole('button', { name: 'Uploaded by me' });
    expect(unattached).toHaveAttribute('aria-pressed', 'false');
    expect(mine).toHaveAttribute('aria-pressed', 'true');

    await user.click(unattached);
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, mine: true, unattached: true });
    await user.click(mine);
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, mine: false });
  });

  it('offers folders only when there are any, and all folders again', async () => {
    renderBar().unmount();
    expect(screen.queryByRole('combobox', { name: 'Folder' })).not.toBeInTheDocument();

    const { user, onChange } = renderBar({ ...noFilters, folder: 4 }, true);
    expect(screen.getByRole('combobox', { name: 'Folder' })).toHaveTextContent('Events');
    await pick(user, 'Folder', 'Posters');
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, folder: 9 });
    await pick(user, 'Folder', 'All folders');
    expect(onChange).toHaveBeenLastCalledWith({ ...noFilters, folder: undefined });
  });
});
