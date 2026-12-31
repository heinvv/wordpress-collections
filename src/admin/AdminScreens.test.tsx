import { screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { makeAppearance, makePermissions, makeRole, renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { AdminScreens } from './AdminScreens';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  window.history.replaceState(null, '', '/wp-admin/admin.php?page=collections');
});

const heading = (name: string) => screen.findByRole('heading', { level: 1, name }, { timeout: 3000 });

describe('AdminScreens', () => {
  withAdminConfig('permissions');

  it('opens Setup', async () => {
    api.answer('GET /admin/setup', 200, { path: 'data', url: 'https://example.test/data', home: 'https://example.test/', items: [] });
    renderAdmin(<AdminScreens screen="setup" />);
    expect(await heading('Setup')).toBeInTheDocument();
  });

  it('opens Appearance', async () => {
    api.answer('GET /admin/appearance', 200, makeAppearance());
    renderAdmin(<AdminScreens screen="appearance" />);
    expect(await heading('Appearance')).toBeInTheDocument();
  });

  it('opens the sign-in page', async () => {
    api.answer('GET /admin/appearance', 200, makeAppearance());
    renderAdmin(<AdminScreens screen="sign-in" />);
    expect(await heading('Sign-in page')).toBeInTheDocument();
  });

  it('opens Permissions', async () => {
    api.answer('GET /admin/permissions', 200, makePermissions());
    renderAdmin(<AdminScreens screen="permissions" />);
    expect(await heading('Permissions & Login')).toBeInTheDocument();
  });

  it('opens one role on Permissions with ?role=', async () => {
    window.history.replaceState(null, '', '/wp-admin/admin.php?page=collections&role=editor_plus');
    api.answer('GET /admin/roles/editor_plus', 200, makeRole());
    renderAdmin(<AdminScreens screen="permissions" />);
    expect(await heading('Editor plus: what this role may do')).toBeInTheDocument();
  });
});
