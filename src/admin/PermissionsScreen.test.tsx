import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { adminUrls, makePermissions, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { PermissionsScreen } from './PermissionsScreen';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const open = async (overview = makePermissions()) => {
  api.answer('GET /admin/permissions', 200, overview);
  const rendered = renderAdmin(<PermissionsScreen />);
  await screen.findByRole('heading', { level: 1, name: 'Permissions & Login' });
  return rendered;
};
const region = (name: string) => screen.getByRole('region', { name });
const chooseWhere = async (user: { click: (element: Element) => Promise<void> }, role: string, worksIn: string) => {
  await user.click(screen.getByRole('combobox', { name: `Where ${role} works` }));
  await user.click(screen.getByRole('option', { name: worksIn }));
};

describe('PermissionsScreen', () => {
  withAdminConfig('permissions');

  it('says when the overview did not load', async () => {
    api.answer('GET /admin/permissions', 500, { code: 'error', message: 'Broken.' });
    renderAdmin(<PermissionsScreen />);
    expect(await screen.findByText('Broken.')).toBeInTheDocument();
  });

  describe('roles', () => {
    it('lists each role with its people, and nothing to change what a role may do', async () => {
      await open();
      const roles = region('Roles');
      expect(within(roles).getByRole('link', { name: '3' })).toHaveAttribute('href', `${adminUrls.users}?role=author`);
      expect(screen.queryByRole('link', { name: 'What it may do' })).not.toBeInTheDocument();
      expect(screen.queryByRole('button', { name: 'Add role' })).not.toBeInTheDocument();
      expect(screen.queryByRole('region', { name: 'Data managers' })).not.toBeInTheDocument();
    });

    it('marks roles changed from the default and puts them back', async () => {
      const roles = makePermissions().roles.map((role) => ({ ...role, byDefault: role.name === 'author' ? ('collections' as const) : ('none' as const) }));
      const { user } = await open(makePermissions({ roles }));
      const table = within(region('Roles'));
      expect(table.getAllByText('Changed')).toHaveLength(2);

      await user.click(table.getByRole('button', { name: 'Back to the default' }));

      expect(table.queryByText('Changed')).not.toBeInTheDocument();
      expect(screen.getByRole('combobox', { name: 'Where Author works' })).toHaveTextContent('Collections Dashboard. No access to WP-Admin');
      expect(screen.getByRole('combobox', { name: 'Where Shop works' })).toHaveTextContent('No access to Collections');
      expect(screen.getByRole('status')).toHaveTextContent('Changes not saved');
    });

    it('shows where each role works, in one choice', async () => {
      await open();
      expect(screen.getByRole('combobox', { name: 'Where Author works' })).toHaveTextContent('No access to Collections');
      expect(screen.getByRole('combobox', { name: 'Where Shop works' })).toHaveTextContent('Collections Dashboard. No access to WP-Admin');
    });

    it('saves which roles use Collections and have the dashboard open', async () => {
      api.answer('PUT /admin/roles', 200, { message: 'Roles saved.', kind: 'success' });
      const { user } = await open();
      await chooseWhere(user, 'Author', 'Collections Dashboard. No access to WP-Admin');
      await chooseWhere(user, 'Shop', 'Collections and WP-Admin');
      expect(screen.getByRole('status')).toHaveTextContent('Changes not saved');
      await user.click(screen.getByRole('button', { name: 'Save roles' }));

      expect(await screen.findByText('Roles saved.')).toBeInTheDocument();
      expect(api.sent('PUT /admin/roles')).toEqual([{ access: ['author', 'shop'], open: ['shop'] }]);
    });

    it('puts the roles back on Discard', async () => {
      const { user } = await open();
      await chooseWhere(user, 'Author', 'Collections Dashboard. No access to WP-Admin');
      await user.click(screen.getByRole('button', { name: 'Discard' }));
      expect(screen.getByRole('combobox', { name: 'Where Author works' })).toHaveTextContent('No access to Collections');
      expect(screen.getByRole('status')).toHaveTextContent('All changes saved');
    });

    it('only shows the roles to someone who may not change them', async () => {
      await open(makePermissions({ canChangeRoles: false }));
      expect(screen.getByRole('combobox', { name: 'Where Author works' })).toHaveAttribute('aria-disabled', 'true');
      expect(screen.getByText('Only people who may change roles in WordPress can change these.')).toBeInTheDocument();
      expect(screen.queryByRole('button', { name: 'Save roles' })).not.toBeInTheDocument();
    });
  });
});
