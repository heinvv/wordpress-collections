import type { ReactElement } from 'react';
import { afterEach, beforeEach, vi } from 'vitest';
import { adminConfig, type AppearanceState, type PermissionsOverview, type Preset, type RoleDetail, type SetupField } from '../admin/adminApi';
import { MessageProvider } from '../components/Messages';
import { defaultThemeSettings } from '../design/themes';
import type { SignInSettings } from '../sign-in/signInConfig';
import { renderWithApp } from './render';

export const adminUrls = {
  permissions: 'https://example.test/wp-admin/admin.php?page=collections-permissions',
  setup: 'https://example.test/wp-admin/admin.php?page=collections-setup',
  appearance: 'https://example.test/wp-admin/admin.php?page=collections-appearance',
  signIn: 'https://example.test/wp-admin/admin.php?page=collections-sign-in',
  users: 'https://example.test/wp-admin/users.php',
};

class SilentResizeObserver {
  observe() {}
  unobserve() {}
  disconnect() {}
}

export const withAdminConfig = (screen: NonNullable<typeof adminConfig.screen>) => {
  beforeEach(() => {
    Object.assign(adminConfig, { screen, urls: adminUrls });
    vi.stubGlobal('ResizeObserver', SilentResizeObserver);
  });
  afterEach(() => {
    delete adminConfig.screen;
    delete adminConfig.urls;
  });
};

export const stubNavigation = () => {
  const assign = vi.fn();
  vi.stubGlobal('location', { ...window.location, assign, href: window.location.href, search: window.location.search, origin: window.location.origin });
  return assign;
};

export const renderAdmin = (ui: ReactElement) => renderWithApp(<MessageProvider>{ui}</MessageProvider>);

export const makeSetupField = (id: string, label: string, changes: Partial<SetupField> = {}): SetupField => ({
  width: '',
  section: '',
  id,
  label,
  custom: '',
  name: id.split(':')[1] ?? id,
  source: 'ACF',
  type: 'text',
  readOnly: false,
  inForm: true,
  inList: false,
  listable: true,
  place: 'main',
  fixed: false,
  group: '',
  where: '',
  ...changes,
});

export const makeRole = (overrides: Partial<RoleDetail> = {}): RoleDetail => ({
  name: 'editor_plus',
  label: 'Editor plus',
  custom: true,
  people: 0,
  isDataManager: false,
  everything: false,
  groups: [
    {
      label: 'Posts',
      capabilities: [
        { name: 'edit_posts', label: 'Edit posts', granted: true },
        { name: 'publish_posts', label: 'Publish posts', granted: false },
      ],
    },
  ],
  ...overrides,
});

export const makePermissions = (overrides: Partial<PermissionsOverview> = {}): PermissionsOverview => ({
  url: 'https://example.test/data/',
  address: 'example.test/data',
  roles: [
    { name: 'administrator', label: 'Administrator', people: 1, access: true, dashboard: 'open', fixed: true, custom: false, granted: ['edit_posts', 'publish_posts'], everything: false },
    { name: 'author', label: 'Author', people: 3, access: false, dashboard: 'closed', fixed: false, custom: false, granted: ['edit_posts'], everything: false },
    { name: 'shop', label: 'Shop', people: 0, access: true, dashboard: 'closed', fixed: false, custom: true, granted: [], everything: false },
  ],
  people: [{ id: 7, name: 'Nora', email: 'nora@example.test', editUrl: 'https://example.test/wp-admin/user-edit.php?user_id=7' }],
  candidates: [{ id: 8, name: 'Sam', login: 'sam' }],
  canChangeRoles: true,
  canCreateUsers: true,
  permissions: [
    {
      label: 'Posts',
      capabilities: [
        { name: 'edit_posts', label: 'Write their own entries' },
        { name: 'publish_posts', label: 'Publish them' },
      ],
    },
  ],
  ...overrides,
});

export const makeSignIn = (overrides: Partial<SignInSettings> = {}): SignInSettings => ({
  enabled: true,
  layout: 'centred',
  background: 'theme',
  backgroundColor: '',
  image: 0,
  heading: '',
  text: '',
  headingSize: 28,
  font: '',
  css: '',
  ...overrides,
});

export const makePreset = (overrides: Partial<Preset> = {}): Preset => ({
  name: 'repository',
  label: 'Repository',
  description: 'Neutral greys and quiet lines.',
  corners: 'default',
  density: 'comfortable',
  font: 'geist',
  style: 'flat',
  headings: 'regular',
  ...overrides,
});

export const makeAppearance = (overrides: Partial<AppearanceState> = {}): AppearanceState => ({
  theme: defaultThemeSettings,
  css: '',
  brand: { logo: 0, logoDark: 0, name: '' },
  brandImages: { logo: null, logoDark: null },
  site: { name: 'Example site', icon: null },
  templates: [],
  slotContent: { madeBy: { name: '', line: '', url: '', logo: 0 }, html: {} },
  slotContentLogo: null,
  login: makeSignIn(),
  loginImage: null,
  signInPreviewUrl: 'https://example.test/data/sign-in?preview=1',
  canEditCss: true,
  changedByCode: false,
  defaults: defaultThemeSettings,
  presets: [makePreset(), makePreset({ name: 'paper', label: 'Paper', description: 'Warm greys.', corners: 'round' })],
  previewUrl: 'https://example.test/data/?preview=1',
  ...overrides,
});
