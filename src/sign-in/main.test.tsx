import { act, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { SignInPageData } from './signInConfig';

const saved: SignInPageData = {
  action: 'https://example.test/wp-login.php',
  field: 'wpcollections_sign_in',
  redirectTo: '/data/',
  login: '',
  failed: false,
  lostPasswordUrl: '/lost',
  site: { name: 'Harbour', url: '/', icon: null, iconDark: null },
  settings: { enabled: true, layout: 'centred', background: 'theme', backgroundColor: '', image: 0, heading: 'Saved heading', text: '', headingSize: 28, font: '' },
  image: null,
  preview: true,
};

const realParent = window.parent;
const appearancePage = { postMessage: vi.fn() };

const startPage = async ({ isPreview }: { isPreview: boolean }) => {
  vi.resetModules();
  document.body.innerHTML = '<div id="collections-dashboard-sign-in"></div>';
  document.head.insertAdjacentHTML('beforeend', '<style id="wpcollections-sign-in-css"></style>');
  window.collectionsDashboardSignIn = saved;
  if (isPreview) {
    window.history.replaceState(null, '', '/?wpcollections_preview=1');
    Object.defineProperty(window, 'parent', { value: appearancePage, configurable: true });
  }
  await act(async () => {
    await import('./main');
  });
  await screen.findByText('Saved heading');
};

const send = (data: unknown, source: unknown = appearancePage) => {
  const event = new MessageEvent('message', { data, origin: window.location.origin });
  Object.defineProperty(event, 'source', { value: source });
  act(() => window.dispatchEvent(event));
};

const signInCss = () => document.getElementById('wpcollections-sign-in-css');

beforeEach(() => {
  window.collectionsDashboardSignIn = undefined;
});

afterEach(() => {
  Object.defineProperty(window, 'parent', { value: realParent, configurable: true });
  window.history.replaceState(null, '', '/');
  signInCss()?.remove();
  document.body.innerHTML = '';
});

describe('the sign-in page', () => {
  it('shows the saved page', async () => {
    await startPage({ isPreview: false });
    expect(screen.getByRole('button', { name: 'Sign in' })).toBeInTheDocument();
  });

  it('ignores preview messages outside the Appearance preview', async () => {
    await startPage({ isPreview: false });
    send({ type: 'wpcollections-preview', login: { heading: 'Tried heading' } });
    expect(screen.getByText('Saved heading')).toBeInTheDocument();
  });

  it('shows nothing without its place on the page', async () => {
    vi.resetModules();
    window.collectionsDashboardSignIn = saved;
    document.body.innerHTML = '';
    await import('./main');
    expect(document.body).toBeEmptyDOMElement();
  });
});

describe('the sign-in page in the Appearance preview', () => {
  it('shows the settings and CSS being tried', async () => {
    await startPage({ isPreview: true });
    send({ type: 'wpcollections-preview', login: { heading: 'Tried heading', css: 'main { gap: 0; }' }, loginImage: '/tried.jpg' });
    expect(screen.getByText('Tried heading')).toBeInTheDocument();
    expect(signInCss()).toHaveTextContent('main { gap: 0; }');
  });

  it('listens to the Appearance page only, and only to sign-in settings', async () => {
    await startPage({ isPreview: true });
    send({ type: 'wpcollections-preview', login: { heading: 'From elsewhere' } }, { postMessage: vi.fn() });
    send({ type: 'wpcollections-preview', theme: {} });
    send({ type: 'other', login: { heading: 'Other' } });
    send(null);
    expect(screen.getByText('Saved heading')).toBeInTheDocument();
  });

  it('keeps the CSS when a message has none', async () => {
    await startPage({ isPreview: true });
    signInCss()!.textContent = 'p { margin: 0; }';
    send({ type: 'wpcollections-preview', login: { text: 'New text' } });
    expect(screen.getByText('New text')).toBeInTheDocument();
    expect(signInCss()).toHaveTextContent('p { margin: 0; }');
  });
});
