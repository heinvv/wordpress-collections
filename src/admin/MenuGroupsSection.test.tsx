import { createEvent, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { MenuGroupsSection } from './MenuGroupsSection';

let api: FakeApi;

const items = [
  { name: 'product', label: 'Products', enabled: true, single: false },
  { name: 'page', label: 'Pages', enabled: true, single: false },
  { name: 'settings', label: 'Settings', enabled: true, single: true },
];

const group = (name: string) => within(screen.getByRole('group', { name }));

beforeEach(() => {
  api = fakeApi();
  api.answerWith('PUT /admin/menu', (body) => [200, { message: 'Menu saved.', kind: 'success', menu: (body as { groups: unknown }).groups }]);
});

describe('MenuGroupsSection', () => {
  withAdminConfig('setup');

  it('keeps every collection under Collections until there are groups, and leaves out single entries', () => {
    renderAdmin(<MenuGroupsSection menu={[]} items={items} />);
    expect(group('Collections').getAllByRole('button').map((chip) => chip.textContent)).toEqual(['Products', 'Pages']);
    expect(screen.getByRole('button', { name: 'Save menu' })).toBeDisabled();
  });

  it('adds a group, moves a collection into it with the menu and saves', async () => {
    const { user } = renderAdmin(<MenuGroupsSection menu={[]} items={items} />);
    await user.click(screen.getByRole('button', { name: 'Add group' }));
    expect(screen.getByRole('button', { name: 'Save menu' })).toBeDisabled();
    await user.type(screen.getByRole('textbox', { name: 'Name of group 1' }), 'Shop');
    await user.click(screen.getByRole('button', { name: 'Move Products to another group' }));
    await user.click(screen.getByRole('menuitem', { name: 'Shop' }));

    expect(group('Shop').getByRole('button', { name: 'Move Products to another group' })).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Save menu' }));
    await waitFor(() => expect(api.sent('PUT /admin/menu')).toEqual([{ groups: [{ label: 'Shop', collections: ['product'] }] }]));
  });

  it('drags a collection into a group', () => {
    renderAdmin(<MenuGroupsSection menu={[{ label: 'Website', collections: [] }]} items={items} />);
    const chip = screen.getByRole('button', { name: 'Move Pages to another group' });
    fireEvent.dragStart(chip, { dataTransfer: { setData: () => undefined, effectAllowed: 'move' } });
    const target = screen.getByRole('group', { name: 'Website' });
    fireEvent(target, createEvent.dragOver(target));
    fireEvent.drop(target);

    expect(group('Website').getByRole('button', { name: 'Move Pages to another group' })).toBeInTheDocument();
  });

  it('puts the collections of a removed group back under Collections', async () => {
    const { user } = renderAdmin(<MenuGroupsSection menu={[{ label: 'Shop', collections: ['product'] }]} items={items} />);
    await user.click(screen.getByRole('button', { name: 'Remove group Shop' }));
    expect(group('Collections').getAllByRole('button').map((chip) => chip.textContent)).toEqual(['Products', 'Pages']);
  });
});
