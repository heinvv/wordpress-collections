import type { StartData } from '../types';

export const makeStart = (overrides: Partial<StartData> = {}): StartData => ({
  siteName: 'Harbour Festival',
  siteUrl: 'https://example.test/',
  icon: null,
  address: 'example.test',
  person: { name: 'Ann Editor', email: 'ann@example.test' },
  canAdminister: false,
  permissionsUrl: 'https://example.test/wp-admin/admin.php?page=permissions',
  setupUrl: 'https://example.test/wp-admin/admin.php?page=setup',
  appearanceUrl: 'https://example.test/wp-admin/admin.php?page=appearance',
  hasAcf: true,
  collections: [{ name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 12, canPublish: true }],
  singles: [],
  mediaCount: 40,
  waiting: 0,
  uploadLimit: 8_000_000,
  ...overrides,
});
