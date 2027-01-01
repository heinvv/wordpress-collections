import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { renderAdmin, withAdminConfig } from '../test/adminFixtures';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import type { GuideState } from './adminApi';
import { SetupGuideScreen } from './SetupGuideScreen';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const makeGuide = (overrides: Partial<GuideState> = {}): GuideState => ({
  step: 0,
  finished: false,
  roles: [
    { name: 'editor', label: 'Editor', people: 3, worksIn: 'none', byDefault: 'collections' },
    { name: 'subscriber', label: 'Subscriber', people: 240, worksIn: 'none', byDefault: 'none' },
  ],
  dataManager: { label: 'Data manager', people: 0 },
  collections: [
    { name: 'post', label: 'Posts', enabled: true, entries: 12 },
    { name: 'page', label: 'Pages', enabled: true, entries: 1 },
  ],
  path: 'data',
  home: 'example.test/',
  canChangeRoles: true,
  ...overrides,
});

const told = (guide: GuideState) => ({ message: 'Saved.', kind: 'success', ...guide });

const open = async (guide = makeGuide()) => {
  api.answer('GET /admin/guide', 200, guide);
  const rendered = renderAdmin(<SetupGuideScreen />);
  await screen.findByRole('heading', { level: 1, name: 'Setup guide' });
  return rendered;
};

describe('SetupGuideScreen', () => {
  withAdminConfig('guide');

  it('walks through people, content and address, and saves each step', async () => {
    api.answer('PUT /admin/guide', 200, told(makeGuide({ step: 1 })));
    api.answer('PUT /admin/guide/people', 200, told(makeGuide({ step: 2 })));
    const { user } = await open();

    await user.click(screen.getByRole('button', { name: 'Start' }));
    expect(screen.getByText(/editors, authors and contributors sign in to example.test\/data/)).toBeInTheDocument();
    expect(screen.getByRole('combobox', { name: 'Where Editor works' })).toHaveTextContent('Collections Dashboard. No access to WP-Admin');
    expect(screen.getByRole('heading', { name: 'Added by Collections: Data manager' })).toBeInTheDocument();

    await user.click(screen.getByRole('combobox', { name: 'Where Subscriber works' }));
    await user.click(screen.getByRole('option', { name: 'Collections and WP-Admin' }));
    expect(screen.getByText('Changed')).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Back to the default' }));
    expect(screen.queryByText('Changed')).not.toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Continue' }));
    expect(api.sent('PUT /admin/guide/people')).toEqual([{ roles: { editor: 'collections', subscriber: 'none' } }]);

    await user.click(await screen.findByRole('checkbox', { name: /Pages/ }));
    await user.click(screen.getByRole('button', { name: 'Continue' }));
    await user.clear(await screen.findByRole('textbox', { name: 'Address' }));
    await user.type(screen.getByRole('textbox', { name: 'Address' }), 'desk');
    api.answer('PUT /admin/guide', 200, { ...told(makeGuide({ step: 4, finished: true, path: 'desk' })), url: 'https://example.test/desk' });
    await user.click(screen.getByRole('button', { name: 'Finish' }));

    expect(api.sent('PUT /admin/guide')).toEqual([{ step: 1 }, { collections: ['post'], step: 3 }, { path: 'desk', step: 4 }]);
    expect(await screen.findByRole('heading', { name: 'You’re all set' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Open the dashboard' })).toHaveAttribute('href', 'https://example.test/desk');
  });

  it('goes on where the administrator stopped', async () => {
    await open(makeGuide({ step: 2 }));
    expect(screen.getByRole('heading', { name: 'Which content shows in the dashboard?' })).toBeInTheDocument();
    expect(within(screen.getByRole('list', { name: 'Steps' })).getByText('Content')).toHaveAttribute('aria-current', 'step');
  });

  it('says that skipping changes nothing for users yet', async () => {
    await open();
    expect(screen.getByRole('link', { name: 'Skip for now' })).toBeInTheDocument();
    expect(screen.getByText('Nothing changes for your users until you confirm who works in Collections.')).toBeInTheDocument();
  });

  it('shows the roles but lets only people who may change roles change them', async () => {
    api.answer('PUT /admin/guide', 200, told(makeGuide({ step: 1 })));
    const { user } = await open(makeGuide({ canChangeRoles: false }));
    await user.click(screen.getByRole('button', { name: 'Start' }));
    expect(screen.getByRole('combobox', { name: 'Where Editor works' })).toHaveAttribute('aria-disabled', 'true');
    expect(screen.getByText('Only people who may change roles in WordPress can change these.')).toBeInTheDocument();
  });
});
