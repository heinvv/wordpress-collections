import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { adminUrls, makePermissions, renderAdmin, stubNavigation, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { PermissionsScreen } from './PermissionsScreen';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const told = { message: 'Done.', kind: 'success' };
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

  it('says where Collections is and links to Setup', async () => {
    await open();
    expect(screen.getByRole('link', { name: 'example.test/data' })).toHaveAttribute('href', 'https://example.test/data/');
    expect(screen.getByRole('link', { name: 'Setup' })).toHaveAttribute('href', adminUrls.setup);
  });

  it('says when the overview did not load', async () => {
    api.answer('GET /admin/permissions', 500, { code: 'error', message: 'Broken.' });
    renderAdmin(<PermissionsScreen />);
    expect(await screen.findByText('Broken.')).toBeInTheDocument();
  });

  describe('what each role may do', () => {
    const dataManager = { name: 'data_manager', label: 'Data manager', people: 1, access: true, dashboard: 'closed' as const, fixed: true, custom: false, granted: ['edit_posts', 'publish_posts'], everything: true };

    it('shows every permission against every role, with links to the roles', async () => {
      await open();
      const compare = within(region('What each role may do'));
      expect(compare.getByRole('link', { name: 'Author' })).toHaveAttribute('href', `${adminUrls.permissions}&role=author`);
      const publish = compare.getByRole('row', { name: /Publish them/ });
      expect(within(publish).getAllByRole('img').map((cell) => cell.getAttribute('aria-label'))).toEqual(['Yes', 'No', 'No']);
    });

    it('says data managers may do everything until their role is changed, and links to it', async () => {
      await open(makePermissions({ roles: [dataManager, ...makePermissions().roles.slice(1)] }));
      expect(within(region('What each role may do')).getByText(/until you change what the role may do/)).toBeInTheDocument();
      expect(within(region('Data managers')).getByRole('link', { name: 'What data managers may do' })).toHaveAttribute('href', `${adminUrls.permissions}&role=data_manager`);
      expect(within(region('Data managers')).getByText(/may change every entry/)).toBeInTheDocument();
    });

    it('says data managers follow their role once it is changed', async () => {
      await open(makePermissions({ roles: [{ ...dataManager, everything: false }, ...makePermissions().roles.slice(1)] }));
      expect(within(region('Data managers')).getByText(/may do what their role allows/)).toBeInTheDocument();
      expect(within(region('What each role may do')).queryByText(/until you change what the role may do/)).not.toBeInTheDocument();
    });

    it('shows role names without links to people who may not change roles', async () => {
      await open(makePermissions({ canChangeRoles: false }));
      expect(within(region('What each role may do')).queryByRole('link', { name: 'Author' })).not.toBeInTheDocument();
    });
  });

  describe('roles', () => {
    it('lists each role with its people and what it may do', async () => {
      await open();
      const roles = region('Roles');
      expect(within(roles).getByRole('link', { name: '3' })).toHaveAttribute('href', `${adminUrls.users}?role=author`);
      expect(within(roles).getAllByRole('link', { name: 'What it may do' }).map((link) => link.getAttribute('href'))).toEqual([
        `${adminUrls.permissions}&role=author`,
        `${adminUrls.permissions}&role=shop`,
      ]);
    });

    it('leaves the fixed role out of the roles table', async () => {
      await open();
      expect(screen.queryByRole('combobox', { name: 'Where Administrator works' })).not.toBeInTheDocument();
    });

    it('marks roles changed from the default and puts them back', async () => {
      const roles = makePermissions().roles.map((role) => ({ ...role, byDefault: role.name === 'author' ? ('collections' as const) : ('none' as const) }));
      const { user } = await open(makePermissions({ roles, guideUrl: 'https://example.test/guide' }));
      const table = within(region('Roles'));
      expect(table.getAllByText('Changed')).toHaveLength(2);
      expect(table.getByRole('link', { name: 'Open the setup guide' })).toHaveAttribute('href', 'https://example.test/guide');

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
      expect(api.sent('PUT /admin/roles')).toEqual([{ access: ['administrator', 'author', 'shop'], open: ['administrator', 'shop'] }]);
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
      expect(screen.queryByRole('link', { name: 'What it may do' })).not.toBeInTheDocument();
      expect(screen.queryByRole('button', { name: 'Add role' })).not.toBeInTheDocument();
    });

    it('adds a role based on Author by default, and opens it', async () => {
      const assign = stubNavigation();
      api.answer('POST /admin/roles', 200, { ...told, role: 'shop_manager' });
      const { user } = await open();
      expect(screen.getByRole('button', { name: 'Add role' })).toBeDisabled();
      await user.type(within(region('Roles')).getByRole('textbox', { name: 'Name' }), 'Shop manager');
      await user.click(screen.getByRole('button', { name: 'Add role' }));

      await waitFor(() => expect(assign).toHaveBeenCalledWith(`${adminUrls.permissions}&role=shop_manager`));
      expect(api.sent('POST /admin/roles')).toEqual([{ label: 'Shop manager', basedOn: 'author' }]);
    });

    it('adds a role based on another one, and tells why it could not', async () => {
      api.answer('POST /admin/roles', 400, { code: 'exists', message: 'That role exists.' });
      const { user } = await open();
      await user.type(within(region('Roles')).getByRole('textbox', { name: 'Name' }), 'Shop');
      await user.click(screen.getByRole('combobox', { name: 'Starts with what this role may do' }));
      await user.click(screen.getByRole('option', { name: 'Shop' }));
      await user.click(screen.getByRole('button', { name: 'Add role' }));

      expect(await screen.findByText('That role exists.')).toBeInTheDocument();
      expect(api.sent('POST /admin/roles')).toEqual([{ label: 'Shop', basedOn: 'shop' }]);
    });

    it('bases a new role on the first one when there is no Author', async () => {
      api.answer('POST /admin/roles', 200, told);
      const { user } = await open(makePermissions({ roles: makePermissions().roles.filter((role) => role.name !== 'author') }));
      await user.type(within(region('Roles')).getByRole('textbox', { name: 'Name' }), 'Shop manager');
      await user.click(screen.getByRole('button', { name: 'Add role' }));
      await screen.findByText('Done.');
      expect(api.sent('POST /admin/roles')).toEqual([{ label: 'Shop manager', basedOn: 'administrator' }]);
    });
  });

  describe('data managers', () => {
    it('lists them, or says there are none', async () => {
      await open(makePermissions({ people: [] }));
      expect(within(region('Data managers')).getByText('No data managers yet. Give access to someone below.')).toBeInTheDocument();
    });

    it('takes away access after asking', async () => {
      api.answer('DELETE /admin/people/7', 200, { message: 'Nora no longer has access.', kind: 'success' });
      const { user } = await open();
      expect(within(region('Data managers')).getByRole('link', { name: 'Nora' })).toBeInTheDocument();
      await user.click(screen.getByRole('button', { name: 'Take away access' }));
      const dialog = screen.getByRole('dialog', { name: 'Take away access for Nora?' });
      await user.click(within(dialog).getByRole('button', { name: 'Take away access' }));

      expect(await screen.findByText('Nora no longer has access.')).toBeInTheDocument();
      expect(api.routes()).toContain('DELETE /admin/people/7');
    });

    it('keeps access when the question is cancelled', async () => {
      const { user } = await open();
      await user.click(screen.getByRole('button', { name: 'Take away access' }));
      await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Cancel' }));
      expect(api.routes()).not.toContain('DELETE /admin/people/7');
    });
  });

  describe('giving access', () => {
    it('makes someone with an account a data manager', async () => {
      api.answer('POST /admin/people', 200, { message: 'Sam is a data manager now.', kind: 'success' });
      const { user } = await open();
      expect(screen.getByRole('button', { name: 'Make data manager' })).toBeDisabled();
      await user.click(screen.getByRole('combobox', { name: 'Someone with an account' }));
      await user.click(screen.getByRole('option', { name: 'Sam (sam)' }));
      await user.click(screen.getByRole('button', { name: 'Make data manager' }));

      expect(await screen.findByText('Sam is a data manager now.')).toBeInTheDocument();
      expect(api.sent('POST /admin/people')).toEqual([{ user: 8 }]);
      expect(screen.getByRole('combobox', { name: 'Someone with an account' })).toHaveValue('');
    });

    it('invites someone new by email, and empties the form', async () => {
      api.answer('POST /admin/invitations', 200, { message: 'Invitation sent.', kind: 'success' });
      const { user } = await open();
      const access = region('Give access');
      expect(within(access).getByRole('button', { name: 'Send invitation' })).toBeDisabled();
      await user.type(within(access).getByRole('textbox', { name: 'Name' }), 'Ada');
      await user.type(within(access).getByRole('textbox', { name: 'Email' }), 'ada@example.test');
      await user.click(within(access).getByRole('button', { name: 'Send invitation' }));

      expect(await screen.findByText('Invitation sent.')).toBeInTheDocument();
      expect(api.sent('POST /admin/invitations')).toEqual([{ name: 'Ada', email: 'ada@example.test' }]);
      expect(within(access).getByRole('textbox', { name: 'Email' })).toHaveValue('');
    });

    it('offers no invitation to someone who may not add people', async () => {
      await open(makePermissions({ canCreateUsers: false }));
      expect(screen.queryByRole('button', { name: 'Send invitation' })).not.toBeInTheDocument();
    });
  });
});
