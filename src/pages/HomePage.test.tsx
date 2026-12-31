import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { makeStart, renderPage } from '../test/pagesFixtures';
import { HomePage } from './HomePage';
import { MissingPage } from './MissingPage';

const address = () => screen.getByRole('status', { name: 'Address' });

describe('HomePage', () => {
  it('opens the first collection', () => {
    renderPage('/', <HomePage />);
    expect(address()).toHaveTextContent('/content/event');
  });

  it('opens the first page of settings when there are no collections', () => {
    renderPage('/', <HomePage />, { start: makeStart({ collections: [], singles: [{ name: 'footer', label: 'Footer', enabled: true }] }) });
    expect(address()).toHaveTextContent('/single/footer');
  });

  it('says there is nothing to manage yet', () => {
    renderPage('/', <HomePage />, { start: makeStart({ collections: [], singles: [] }) });
    expect(screen.getByText('No content to manage yet')).toBeInTheDocument();
    expect(address()).toHaveTextContent(/^\/$/);
  });
});

describe('MissingPage', () => {
  it('says the page does not exist and links back to the content', async () => {
    const { user } = renderPage('/missing', <MissingPage />);
    expect(screen.getByText('Nothing here')).toBeInTheDocument();
    await user.click(screen.getByRole('link', { name: 'Go to your content' }));
    expect(address()).toHaveTextContent(/^\/$/);
  });
});
