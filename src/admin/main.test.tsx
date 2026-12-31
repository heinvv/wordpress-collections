import { screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { makePermissions } from '../test/adminFixtures';
import { fakeApi } from '../test/fakeApi';

afterEach(() => {
  document.getElementById('wpcollections-admin')?.remove();
});

describe('the wp-admin screens', () => {
  it('opens the screen the page asks for in its root element', async () => {
    vi.stubGlobal('ResizeObserver', class { observe() {} disconnect() {} });
    vi.stubGlobal('matchMedia', () => ({ matches: false, addEventListener: () => undefined, removeEventListener: () => undefined, addListener: () => undefined, removeListener: () => undefined }));
    const api = fakeApi();
    api.answer('GET /admin/permissions', 200, makePermissions());
    const root = document.createElement('div');
    root.id = 'wpcollections-admin';
    root.dataset.screen = 'permissions';
    document.body.append(root);

    await import('./main');

    expect(await screen.findByRole('heading', { level: 1, name: 'Permissions & Login' }, { timeout: 3000 })).toBeInTheDocument();
  });
});
