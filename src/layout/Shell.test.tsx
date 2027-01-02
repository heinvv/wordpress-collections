import { act, screen, waitFor, within } from '@testing-library/react';
import { createMemoryRouter, RouterProvider } from 'react-router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { config } from '../api';
import { AppThemeProvider } from '../design/AppTheme';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { makeStart } from '../test/layoutFixtures';
import { renderWithApp } from '../test/render';
import { useStartData } from './useStartData';
import { Shell } from './Shell';

const PageShowingSite = () => <p>Page of {useStartData().siteName}</p>;

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  vi.stubGlobal('scrollTo', vi.fn());
});

afterEach(() => {
  config.slots = undefined;
  window.collectionsDashboardTheme = undefined;
});

const renderShell = (path = '/') => {
  const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }, { index: true, element: <PageShowingSite /> }] }], { initialEntries: [path] });
  return { router, ...renderWithApp(<RouterProvider router={router} />) };
};

describe('Shell', () => {
  it('waits for the start data, then shows the sidebar and the page with it', async () => {
    api.answer('GET /start', 200, makeStart());
    renderShell();
    expect(screen.getByRole('progressbar', { name: 'Loading' })).toBeInTheDocument();
    expect(await screen.findByText('Page of Harbour Festival')).toBeInTheDocument();
    expect(screen.getAllByRole('navigation', { name: 'Content' }).length).toBeGreaterThan(0);
  });

  it('marks its areas, menu groups and menu items with stable attributes for CSS', async () => {
    api.answer('GET /start', 200, makeStart({ canAdminister: true, singles: [{ name: 'contact', label: 'Contact details', enabled: true }] }));
    const { container } = renderShell();
    await screen.findByText('Page of Harbour Festival');
    expect(container.querySelector('[data-layout="sidebar-left"]')).not.toBeNull();
    expect(['sidebar', 'main', 'phone-bar', 'site', 'person'].filter((area) => !container.querySelector(`[data-area="${area}"]`))).toEqual([]);
    const sidebar = container.querySelector('[data-area="sidebar"]') as HTMLElement;
    expect([...sidebar.querySelectorAll('[data-nav-group]')].map((group) => group.getAttribute('data-nav-group'))).toEqual(['collections', 'singles', 'files', 'administrator']);
    expect(sidebar.querySelector('[data-nav-group="collections"] [data-nav-item="event"]')).toHaveTextContent('Events');
    expect(sidebar.querySelector('[data-nav-item="media"]')).toHaveAttribute('href', '/media');
    expect(sidebar.querySelector('[data-nav-group="singles"] [data-nav-item="contact"]')).toHaveTextContent('Contact details');
    expect(sidebar.querySelector('[data-nav-item="setup"]')).not.toBeNull();
  });

  const renderShellWithLayout = async (layout: string, start = makeStart()) => {
    window.collectionsDashboardTheme = { layout };
    api.answer('GET /start', 200, start);
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }, { index: true, element: <PageShowingSite /> }] }], { initialEntries: ['/content/event'] });
    const rendered = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    return rendered;
  };

  it('puts the sidebar on the right when the look says so', async () => {
    const { container } = await renderShellWithLayout('sidebar-right');
    expect(container.querySelector('[data-layout="sidebar-right"]')).toHaveStyle({ flexDirection: 'row-reverse' });
  });

  it('shows a tab bar at the bottom on a phone when the look says so, but not while editing', async () => {
    window.collectionsDashboardTheme = { phoneMenu: 'tab-bar' };
    api.answer('GET /start', 200, makeStart());
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }] }], { initialEntries: ['/content/event'] });
    const { container, user } = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    const tabs = container.querySelector('[data-area="tab-bar"]') as HTMLElement;
    expect([...tabs.querySelectorAll('a')].map((link) => link.getAttribute('href'))).toEqual(['/content/event', '/media']);
    expect(screen.queryByRole('button', { name: 'Show menu', hidden: true })).toBeNull();
    await user.click(within(tabs).getByRole('button', { name: 'Menu', hidden: true }));
    expect(await screen.findByRole('presentation')).toBeInTheDocument();
    await act(() => router.navigate('/content/event/12'));
    expect(container.querySelector('[data-area="tab-bar"]')).toBeNull();
    expect(screen.getByRole('button', { name: 'Show menu', hidden: true })).toBeInTheDocument();
  });

  it('shows a narrow rail of icons, widened with a button that the browser remembers', async () => {
    window.localStorage.removeItem('collections-dashboard-rail');
    const { container, user } = await renderShellWithLayout('icon-rail');
    const sidebar = container.querySelector('[data-area="sidebar"]') as HTMLElement;
    expect(within(sidebar).getByRole('link', { name: 'Events' })).toHaveAttribute('href', '/content/event');
    expect(within(sidebar).queryByText('Collections')).toBeNull();
    await user.click(within(sidebar).getByRole('button', { name: 'Widen the menu' }));
    expect(within(sidebar).getByText('Collections')).toBeInTheDocument();
    expect(window.localStorage.getItem('collections-dashboard-rail')).toBe('wide');
    await user.click(within(sidebar).getByRole('button', { name: 'Narrow the menu' }));
    expect(window.localStorage.getItem('collections-dashboard-rail')).toBe('narrow');
  });

  it('opens and closes the menu groups, remembered by the browser, but keeps the group of the current page open', async () => {
    window.localStorage.removeItem('collections-dashboard-closed-groups');
    window.collectionsDashboardTheme = { menuGroups: 'collapsible' };
    api.answer('GET /start', 200, makeStart({ canAdminister: true }));
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }] }], { initialEntries: ['/content/event'] });
    const { container, user } = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    const sidebar = container.querySelector('[data-area="sidebar"]') as HTMLElement;
    expect(within(sidebar).queryByRole('button', { name: 'Collections' })).toBeNull();
    const administrator = within(sidebar).getByRole('button', { name: 'Administrator' });
    expect(administrator).toHaveAttribute('aria-expanded', 'true');
    await user.click(administrator);
    expect(administrator).toHaveAttribute('aria-expanded', 'false');
    expect(within(sidebar).queryByRole('link', { name: 'Setup' })).toBeNull();
    expect(window.localStorage.getItem('collections-dashboard-closed-groups')).toBe('["administrator"]');
    await user.click(administrator);
    expect(within(sidebar).getByRole('link', { name: 'Setup' })).toBeInTheDocument();
    window.localStorage.removeItem('collections-dashboard-closed-groups');
  });

  it('shows one menu group at a time as tabs, starting with the group of the current page', async () => {
    window.collectionsDashboardTheme = { menuGroups: 'tabs' };
    api.answer('GET /start', 200, makeStart({ canAdminister: true }));
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }] }], { initialEntries: ['/media'] });
    const { container, user } = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    const sidebar = within(container.querySelector('[data-area="sidebar"]') as HTMLElement);
    expect(sidebar.getAllByRole('tab').map((tab) => tab.textContent)).toEqual(['Collections', 'Files', 'Administrator']);
    const files = sidebar.getByRole('tab', { name: 'Files' });
    expect(files).toHaveAttribute('aria-selected', 'true');
    expect(sidebar.getByRole('tabpanel', { name: 'Files' })).toHaveTextContent('Media');
    expect(sidebar.queryByRole('link', { name: /Events/ })).toBeNull();

    await user.click(sidebar.getByRole('tab', { name: 'Collections' }));
    expect(sidebar.getByRole('link', { name: 'Events 12' })).toBeInTheDocument();
    expect(sidebar.queryByRole('link', { name: /Media/ })).toBeNull();

    await user.keyboard('{End}');
    expect(sidebar.getByRole('tab', { name: 'Administrator' })).toHaveFocus();
    expect(sidebar.getByRole('link', { name: 'Setup' })).toBeInTheDocument();
    await user.keyboard('{ArrowRight}');
    expect(sidebar.getByRole('tab', { name: 'Collections' })).toHaveAttribute('aria-selected', 'true');
    await user.keyboard('{ArrowLeft}{Home}');
    expect(sidebar.getByRole('tab', { name: 'Collections' })).toHaveFocus();
  });

  it('shows the groups in a rail and the links of the chosen group beside it, with Two levels', async () => {
    window.collectionsDashboardTheme = { layout: 'two-levels' };
    api.answer('GET /start', 200, makeStart({ canAdminister: true }));
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }] }], { initialEntries: ['/content/event'] });
    const { container, user } = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    const sidebar = container.querySelector('[data-area="sidebar"]') as HTMLElement;
    const rail = within(sidebar.querySelector('[data-area="group-rail"]') as HTMLElement);
    expect(rail.getByRole('tablist')).toHaveAttribute('aria-orientation', 'vertical');
    expect(rail.getAllByRole('tab').map((tab) => tab.textContent)).toEqual(['Collections', 'Files', 'Administrator']);
    expect(rail.getByRole('tab', { name: 'Collections' })).toHaveAttribute('aria-selected', 'true');
    expect(within(sidebar).getByRole('tabpanel', { name: 'Collections' })).toHaveTextContent('Events');

    await user.click(rail.getByRole('tab', { name: 'Files' }));
    await user.keyboard('{ArrowDown}');
    expect(rail.getByRole('tab', { name: 'Administrator' })).toHaveFocus();
    expect(within(sidebar).getByRole('link', { name: 'Setup' })).toBeInTheDocument();
  });

  it('gives the menu its own colours, width and the header style when they are chosen', async () => {
    window.collectionsDashboardTheme = { sidebarColors: 'own', sidebarWidth: 'wide', header: 'tinted' };
    api.answer('GET /start', 200, makeStart());
    const router = createMemoryRouter([{ path: '/', element: <Shell />, children: [{ path: '*', element: <PageShowingSite /> }] }], { initialEntries: ['/content/event'] });
    const { container } = renderWithApp(
      <AppThemeProvider>
        <RouterProvider router={router} />
      </AppThemeProvider>,
    );
    await screen.findByText('Page of Harbour Festival');
    expect(container.querySelector('[data-area="sidebar"] nav')).toHaveAttribute('data-colours', 'own');
    expect(container.querySelector('[data-area="sidebar"]')).toHaveStyle({ width: '296px' });
    expect(container.querySelector('[data-area="main"]')).toHaveAttribute('data-header', 'tinted');
  });

  it('shows the menu as a bar across the top, with a menu per group', async () => {
    const { container, user } = await renderShellWithLayout(
      'top-bar',
      makeStart({
        canAdminister: true,
        collections: [
          { name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 12, canPublish: true },
          { name: 'product', label: 'Products', singular: 'Product', enabled: true, count: 3, canPublish: true },
        ],
      }),
    );
    expect(container.querySelector('[data-area="sidebar"]')).toBeNull();
    const bar = container.querySelector('[data-area="top-bar"]') as HTMLElement;
    expect(within(bar).getByRole('link', { name: 'Media' })).toHaveAttribute('href', '/media');
    const collections = within(bar).getByRole('button', { name: 'Collections' });
    expect(collections).toHaveAttribute('data-current', 'true');
    await user.click(collections);
    expect(await screen.findByRole('menuitem', { name: 'Events 12' })).toHaveAttribute('href', '/content/event');
    await user.keyboard('{Escape}');
    await user.click(within(bar).getByRole('button', { name: 'Administrator' }));
    expect(await screen.findByRole('menuitem', { name: 'Setup' })).toHaveAttribute('data-nav-item', 'setup');
  });

  it('says what went wrong and tries again', async () => {
    api.answer('GET /start', 500, { message: 'The database is away.' });
    const { user } = renderShell();
    expect(await screen.findByRole('alert')).toHaveTextContent('The database is away.');
    api.answer('GET /start', 200, makeStart());
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByText('Page of Harbour Festival')).toBeInTheDocument();
  });

  it('points to waiting changes on the overview pages', async () => {
    api.answer('GET /start', 200, makeStart({ waiting: 3 }));
    renderShell('/content/event');
    expect(await screen.findByText('3 changes')).toBeInTheDocument();
    expect(screen.getByText('not on the website yet')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Review and publish' })).toHaveAttribute('href', '/changes');
  });

  it.each(['/content/event/5', '/single/settings', '/changes'])('leaves out the waiting bar on %s', async (path) => {
    api.answer('GET /start', 200, makeStart({ waiting: 3 }));
    renderShell(path);
    await screen.findByText('Page of Harbour Festival');
    expect(screen.queryByText('not on the website yet')).not.toBeInTheDocument();
  });

  it('opens the menu on a phone and closes it on the next page', async () => {
    api.answer('GET /start', 200, makeStart());
    const { user, router } = renderShell();
    const phoneMenuButton = await screen.findByRole('button', { name: 'Show menu', hidden: true });
    await user.click(phoneMenuButton);
    const drawer = await screen.findByRole('presentation');
    expect(within(drawer).getByRole('navigation', { name: 'Content' })).toBeInTheDocument();
    await router.navigate('/media');
    await waitFor(() => expect(screen.queryByRole('presentation')).not.toBeInTheDocument());
  });

  it('closes the phone menu with Escape', async () => {
    api.answer('GET /start', 200, makeStart());
    const { user } = renderShell();
    await user.click(await screen.findByRole('button', { name: 'Show menu', hidden: true }));
    await screen.findByRole('presentation');
    await user.keyboard('{Escape}');
    await waitFor(() => expect(screen.queryByRole('presentation')).not.toBeInTheDocument());
  });

  it('shows what the site added above and below every page', async () => {
    config.slots = { header: ['<p>Festival week</p>'], footer: ['<p>Made by the crew</p>'] };
    api.answer('GET /start', 200, makeStart());
    renderShell();
    expect(await screen.findByText('Festival week')).toBeInTheDocument();
    expect(screen.getByRole('contentinfo')).toHaveTextContent('Made by the crew');
  });
});
