import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { adminUrls, makeRole, renderAdmin, stubNavigation, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { RoleScreen } from './RoleScreen';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const capability = (name: RegExp) => screen.getByRole('checkbox', { name });

describe('RoleScreen', () => {
  withAdminConfig('permissions');

  it('shows what the role may do, with a way back', async () => {
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    renderAdmin(<RoleScreen name="editor_plus" />);

    expect(await screen.findByRole('heading', { level: 1, name: 'Editor plus: what this role may do' })).toBeInTheDocument();
    expect(capability(/Edit posts/)).toBeChecked();
    expect(capability(/Publish posts/)).not.toBeChecked();
    expect(screen.getByRole('link', { name: 'Permissions & Login' })).toHaveAttribute('href', adminUrls.permissions);
  });

  it('ticks and unticks permissions', async () => {
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    const { user } = renderAdmin(<RoleScreen name="editor_plus" />);
    await user.click(await screen.findByRole('checkbox', { name: /Publish posts/ }));
    await user.click(capability(/Edit posts/));
    expect(capability(/Publish posts/)).toBeChecked();
    expect(capability(/Edit posts/)).not.toBeChecked();
  });

  it('shows Save in the bar once a permission changes, and saves the ticked ones', async () => {
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    api.answer('PUT /admin/roles/editor_plus', 200, { message: 'Permissions saved.', kind: 'success' });
    const { user } = renderAdmin(<RoleScreen name="editor_plus" />);
    await user.click(await screen.findByRole('checkbox', { name: /Publish posts/ }));
    await user.click(capability(/Edit posts/));
    await user.click(screen.getByRole('button', { name: 'Save permissions' }));

    expect(await screen.findByText('Permissions saved.')).toBeInTheDocument();
    expect(api.sent('PUT /admin/roles/editor_plus')).toEqual([{ capabilities: ['publish_posts'] }]);
  });

  it('removes a custom role nobody has after asking, and goes back to Permissions', async () => {
    const assign = stubNavigation();
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    api.answer('DELETE /admin/roles/editor_plus', 200, { message: 'Removed.', kind: 'success' });
    const { user } = renderAdmin(<RoleScreen name="editor_plus" />);
    await user.click(await screen.findByRole('button', { name: 'Remove role' }));
    const dialog = screen.getByRole('dialog', { name: 'Remove Editor plus?' });
    await user.click(within(dialog).getByRole('button', { name: 'Remove role' }));

    await waitFor(() => expect(assign).toHaveBeenCalledWith(adminUrls.permissions));
  });

  it('keeps the role when the removal is cancelled', async () => {
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    const { user } = renderAdmin(<RoleScreen name="editor_plus" />);
    await user.click(await screen.findByRole('button', { name: 'Remove role' }));
    await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    expect(api.routes()).not.toContain('DELETE /admin/roles/editor_plus');
  });

  it('cannot remove a role someone still has', async () => {
    api.answer('GET /admin/roles/editor_plus', 200, makeRole({ people: 2 }));
    renderAdmin(<RoleScreen name="editor_plus" />);
    expect(await screen.findByRole('button', { name: 'Remove role' })).toBeDisabled();
  });

  it('offers no removal for a role of WordPress itself', async () => {
    api.answer('GET /admin/roles/author', 200, makeRole({ name: 'author', label: 'Author', custom: false }));
    renderAdmin(<RoleScreen name="author" />);
    await screen.findByRole('heading', { level: 1, name: 'Author: what this role may do' });
    expect(screen.queryByRole('button', { name: 'Remove role' })).not.toBeInTheDocument();
  });

  it('explains that data managers may do everything until the role is changed', async () => {
    const everything = [{ label: 'Posts', capabilities: [{ name: 'edit_posts', label: 'Edit posts', granted: true }] }];
    api.answer('GET /admin/roles/data_manager', 200, makeRole({ name: 'data_manager', label: 'Data manager', custom: false, isDataManager: true, everything: true, groups: everything }));
    renderAdmin(<RoleScreen name="data_manager" />);
    expect(await screen.findByText(/may change everything in Collections now/)).toBeInTheDocument();
    expect(screen.getByRole('checkbox', { name: /Edit posts/ })).toBeChecked();
    expect(screen.queryByRole('button', { name: 'Let data managers change everything' })).not.toBeInTheDocument();
  });

  it('lets data managers change everything again once the role was changed', async () => {
    api.answer('GET /admin/roles/data_manager', 200, makeRole({ name: 'data_manager', label: 'Data manager', custom: false, isDataManager: true }));
    api.answer('POST /admin/roles/data_manager/everything', 200, { message: 'Data managers may change everything in Collections again.', kind: 'success' });
    const { user } = renderAdmin(<RoleScreen name="data_manager" />);
    await user.click(await screen.findByRole('button', { name: 'Let data managers change everything' }));
    expect(await screen.findByText('Data managers may change everything in Collections again.')).toBeInTheDocument();
    expect(api.routes()).toContain('POST /admin/roles/data_manager/everything');
  });

  it('says when the role did not load, and tries again', async () => {
    api.answer('GET /admin/roles/editor_plus', 404, { code: 'not_found', message: 'No such role.' });
    const { user } = renderAdmin(<RoleScreen name="editor_plus" />);
    expect(await screen.findByText('No such role.')).toBeInTheDocument();

    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByRole('checkbox', { name: /Edit posts/ })).toBeInTheDocument();
  });
});
