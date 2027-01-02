import { screen, waitFor, within } from '@testing-library/react';
import { MemoryRouter } from 'react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { config } from '../api';
import { makeStart } from '../test/layoutFixtures';
import { renderWithApp } from '../test/render';
import type { StartData } from '../types';
import { ColorModeMenu } from './ColorModeMenu';
import { SidebarContent } from './SidebarContent';

const renderSidebar = (start: StartData) =>
  renderWithApp(
    <MemoryRouter>
      <SidebarContent start={start} />
    </MemoryRouter>,
  );

afterEach(() => {
  config.version = undefined;
  config.signOutUrl = '';
  config.slots = undefined;
});

describe('SidebarContent', () => {
  it('links to the website, each collection with its count, and the media', () => {
    renderSidebar(makeStart());
    expect(screen.getByRole('link', { name: 'Open the website' })).toHaveAttribute('href', 'https://example.test/');
    expect(screen.getByText('H')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Events 12' })).toHaveAttribute('href', '/content/event');
    expect(screen.getByRole('link', { name: 'Media 40' })).toHaveAttribute('href', '/media');
  });

  it('shows the icon of each collection, or a folder without one', () => {
    const { container } = renderSidebar(
      makeStart({
        collections: [
          { name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 12, icon: 'dashicons-calendar-alt' },
          { name: 'note', label: 'Notes', singular: 'Note', enabled: true, count: 1 },
        ],
      }),
    );
    expect(container.querySelector('[data-nav-item="event"] .dashicons-calendar-alt')).not.toBeNull();
    expect(container.querySelector('[data-nav-item="note"] svg')).not.toBeNull();
  });

  it('shows the groups the administrator made first, and the other collections under Collections', () => {
    const { container } = renderSidebar(
      makeStart({
        collections: [
          { name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 12 },
          { name: 'product', label: 'Products', singular: 'Product', enabled: true, count: 3 },
        ],
        menu: [{ label: 'Shop', collections: ['product', 'coupon'] }],
      }),
    );
    const groupNames = [...container.querySelectorAll('[data-nav-group]')].map((group) => group.getAttribute('data-nav-group'));
    expect(groupNames.slice(0, 2)).toEqual(['own-0', 'collections']);
    expect(within(container.querySelector<HTMLElement>('[data-nav-group="own-0"]')!).getByText('Shop')).toBeInTheDocument();
    expect(within(container.querySelector<HTMLElement>('[data-nav-group="own-0"]')!).getByRole('link', { name: 'Products 3' })).toBeInTheDocument();
    expect(within(container.querySelector<HTMLElement>('[data-nav-group="collections"]')!).getByRole('link', { name: 'Events 12' })).toBeInTheDocument();
  });

  it('shows the site icon, with its own version for dark mode', () => {
    const { container } = renderSidebar(makeStart({ icon: '/light.png', iconDark: '/dark.png' }));
    expect(container.querySelector('img[data-mode="light"]')).toHaveAttribute('src', '/light.png');
    expect(container.querySelector('img[data-mode="dark"]')).toHaveAttribute('src', '/dark.png');
  });

  it('uses the one icon in both modes when there is no dark one', () => {
    const { container } = renderSidebar(makeStart({ icon: '/light.png' }));
    expect(container.querySelector('img[data-mode="dark"]')).toHaveAttribute('src', '/light.png');
  });

  it('lists single entries only when there are some', () => {
    renderSidebar(makeStart());
    expect(screen.queryByText('Single entries')).not.toBeInTheDocument();
    renderSidebar(makeStart({ singles: [{ name: 'contact', label: 'Contact details', enabled: true }] }));
    expect(screen.getByRole('link', { name: 'Contact details' })).toHaveAttribute('href', '/single/contact');
  });

  it('shows the wp-admin screens to administrators only', () => {
    renderSidebar(makeStart());
    expect(screen.queryByRole('link', { name: 'Setup' })).not.toBeInTheDocument();
    expect(screen.getByText('Data manager')).toBeInTheDocument();
    renderSidebar(makeStart({ canAdminister: true }));
    expect(screen.getByRole('link', { name: 'Permissions' })).toHaveAttribute('href', makeStart().permissionsUrl);
    expect(screen.getByRole('link', { name: 'Setup' })).toHaveAttribute('href', makeStart().setupUrl);
    expect(screen.getByRole('link', { name: 'Appearance' })).toHaveAttribute('href', makeStart().appearanceUrl);
    expect(screen.getByText('Administrator', { selector: 'span, p' })).toBeInTheDocument();
  });

  it('names the person and their role, offers to sign out and shows the version', () => {
    config.signOutUrl = 'https://example.test/sign-out';
    config.version = '1.2.0';
    renderSidebar(makeStart({ person: { name: 'Ann Editor', email: 'ann@example.test', role: 'Editor' } }));
    expect(screen.getByText('Ann Editor')).toBeInTheDocument();
    expect(screen.getByText('Editor')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Sign out' })).toHaveAttribute('href', 'https://example.test/sign-out');
    expect(screen.getByText('Version 1.2.0')).toBeInTheDocument();
  });

  it('shows what the site added at the top and the bottom of the sidebar', () => {
    config.slots = { 'sidebar.top': ['<p>Season 2027</p>'], 'sidebar.bottom': ['<p>Help desk</p>'] };
    renderSidebar(makeStart());
    expect(screen.getByText('Season 2027')).toBeInTheDocument();
    expect(screen.getByText('Help desk')).toBeInTheDocument();
  });
});

describe('ColorModeMenu', () => {
  it('follows the device until the person picks a mode, and remembers the pick', async () => {
    const { user } = renderWithApp(<ColorModeMenu />);
    await user.click(screen.getByRole('button', { name: 'Appearance' }));
    const menu = screen.getByRole('menu');
    expect(within(menu).getByRole('menuitemradio', { name: 'Same as device' })).toHaveAttribute('aria-checked', 'true');

    await user.click(within(menu).getByRole('menuitemradio', { name: 'Dark' }));
    await user.click(await screen.findByRole('button', { name: 'Appearance' }));
    expect(screen.getByRole('menuitemradio', { name: 'Dark' })).toHaveAttribute('aria-checked', 'true');
    expect(screen.getByRole('menuitemradio', { name: 'Light' })).toHaveAttribute('aria-checked', 'false');
    await waitFor(() => expect(document.documentElement).toHaveAttribute('data-color-scheme', 'dark'));
  });
});
