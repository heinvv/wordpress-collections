import { screen, waitFor, within } from '@testing-library/react';
import { createMemoryRouter, RouterProvider } from 'react-router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { AppThemeProvider } from '../design/AppTheme';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { makeStart } from '../test/layoutFixtures';
import { renderWithApp } from '../test/render';
import { Shell } from './Shell';

let api: FakeApi;


const start = makeStart({
  collections: [
    { name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 12 },
    { name: 'venue', label: 'Venues', singular: 'Venue', enabled: true, count: 3 },
  ],
  singles: [{ name: 'contact', label: 'Contact details', enabled: true }],
});

const renderShell = () => {
  const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <p>A page</p> }, { index: true, element: <p>A page</p> }] }], { initialEntries: ['/'] });
  return { router, ...renderWithApp(
    <AppThemeProvider>
      <RouterProvider router={router} />
    </AppThemeProvider>,
  ) };
};

beforeEach(() => {
  api = fakeApi();
  vi.stubGlobal('scrollTo', vi.fn());
  api.answer('GET /start', 200, start);
  api.answer('GET /search?words=ve', 200, { entries: [] });
  api.answer('GET /search?words=harbour', 200, { entries: [{ id: 7, collection: 'event', title: 'Harbour concert', state: 'unchanged' }] });
});

afterEach(() => {
  window.collectionsDashboardTheme = undefined;
});

const searchBox = () => screen.getByRole('combobox', { name: 'Search collections and entries' });

describe('MenuSearch', () => {
  it('opens with Ctrl K from anywhere and finds collections by their name', async () => {
    const { user } = renderShell();
    await screen.findByText('A page');
    expect(screen.queryByRole('dialog', { name: 'Search' })).not.toBeInTheDocument();
    await user.keyboard('{Control>}k{/Control}');
    expect(searchBox()).toHaveFocus();

    await user.type(searchBox(), 've');
    const listbox = within(screen.getByRole('listbox'));
    expect(listbox.getByRole('option', { name: 'Events 12' })).toBeInTheDocument();
    expect(listbox.getByRole('option', { name: 'Venues 3' })).toBeInTheDocument();
    expect(listbox.queryByRole('option', { name: /Contact/ })).not.toBeInTheDocument();
  });

  it('finds entries and opens the one chosen', async () => {
    const { user, router } = renderShell();
    await screen.findByText('A page');
    await user.keyboard('{Meta>}k{/Meta}');
    await user.type(searchBox(), 'harbour');
    const found = await screen.findByRole('option', { name: 'Harbour concert Events' });
    await user.click(found);

    await waitFor(() => expect(router.state.location.pathname).toBe('/content/event/7'));
    expect(screen.queryByRole('dialog', { name: 'Search' })).not.toBeInTheDocument();
  });

  it('finds single entries and says when nothing is found', async () => {
    const { user, router } = renderShell();
    await screen.findByText('A page');
    await user.keyboard('{Control>}k{/Control}');
    await user.type(searchBox(), 'c');
    await user.keyboard('{ArrowDown}{Enter}');
    expect(router.state.location.pathname).toBe('/single/contact');

    await user.keyboard('{Control>}k{/Control}');
    await user.type(searchBox(), 'x');
    expect(screen.getByText('Nothing found.')).toBeInTheDocument();
  });

  it('shows a search box at the top of the menu when Appearance says so', async () => {
    window.collectionsDashboardTheme = { menuSearch: 'top' };
    const { user, container } = renderShell();
    await screen.findByText('A page');
    const sidebar = within(container.querySelector('[data-area="sidebar"]') as HTMLElement);
    await user.click(sidebar.getByRole('button', { name: /^Search/ }));
    expect(searchBox()).toHaveFocus();
  });

  it('shows no search box in the menu by default', async () => {
    const { container } = renderShell();
    await screen.findByText('A page');
    expect(container.querySelector('[data-area="search"]')).toBeNull();
  });
});
