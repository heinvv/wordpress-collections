import type { Theme } from '@mui/material/styles';
import { act, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { fonts } from './themes';
import { radiusDefaults } from './tokens';

const roundCorners = '10';
const defaultCorners = String(radiusDefaults.control);

const makeThemeReport = (useTheme: () => Theme) => () => {
  const theme = useTheme();
  return (
    <dl>
      <dt>Corners</dt>
      <dd data-testid="corners">{theme.shape.borderRadius}</dd>
      <dt>Font</dt>
      <dd data-testid="font">{theme.typography.fontFamily}</dd>
    </dl>
  );
};

const loadProvider = async () => {
  const { AppThemeProvider } = await import('./AppTheme');
  const ThemeReport = makeThemeReport((await import('@mui/material/styles')).useTheme);
  return (
    <AppThemeProvider>
      <ThemeReport />
    </AppThemeProvider>
  );
};

const realParent = window.parent;

afterEach(() => {
  window.collectionsDashboardTheme = undefined;
  Object.defineProperty(window, 'parent', { value: realParent, configurable: true });
  window.history.replaceState(null, '', '/');
  document.getElementById('wpcollections-custom-css')?.remove();
  document.documentElement.removeAttribute('data-color-scheme');
});

describe('AppThemeProvider in the app', () => {
  beforeEach(() => {
    vi.resetModules();
  });

  it('shows the saved theme', async () => {
    window.collectionsDashboardTheme = { corners: 'round', font: 'serif' };
    render(await loadProvider());
    expect(screen.getByTestId('corners')).toHaveTextContent(roundCorners);
    expect(screen.getByTestId('font')).toHaveTextContent(fonts.serif);
  });

  it('ignores preview messages outside the Appearance preview', async () => {
    render(await loadProvider());
    act(() => window.dispatchEvent(new MessageEvent('message', { data: { type: 'wpcollections-preview', theme: { corners: 'round' } }, origin: window.location.origin })));
    expect(screen.getByTestId('corners')).toHaveTextContent(defaultCorners);
  });
});

describe('AppThemeProvider in the preview on the Appearance page', () => {
  const appearancePage = { postMessage: vi.fn() };

  const sendFrom = (source: unknown, data: unknown, origin = window.location.origin) => {
    const event = new MessageEvent('message', { data, origin });
    Object.defineProperty(event, 'source', { value: source });
    act(() => window.dispatchEvent(event));
  };

  const renderPreview = async () => {
    vi.resetModules();
    window.history.replaceState(null, '', '/?wpcollections_preview=1');
    Object.defineProperty(window, 'parent', { value: appearancePage, configurable: true });
    return render(await loadProvider());
  };

  it('tells the Appearance page it is ready', async () => {
    await renderPreview();
    expect(appearancePage.postMessage).toHaveBeenCalledWith({ type: 'wpcollections-preview-ready' }, window.location.origin);
  });

  it('shows the theme, the CSS and the mode the Appearance page sends', async () => {
    await renderPreview();
    sendFrom(appearancePage, { type: 'wpcollections-preview', theme: { corners: 'round', font: 'typewriter' }, css: 'body { color: red; }', mode: 'dark' });
    expect(screen.getByTestId('corners')).toHaveTextContent(roundCorners);
    expect(screen.getByTestId('font')).toHaveTextContent(fonts.typewriter);
    expect(document.getElementById('wpcollections-custom-css')).toHaveTextContent('body { color: red; }');
    expect(document.documentElement).toHaveAttribute('data-color-scheme', 'dark');

    sendFrom(appearancePage, { type: 'wpcollections-preview', theme: {}, css: 'p { margin: 0; }', mode: 'sepia' });
    expect(document.querySelectorAll('#wpcollections-custom-css')).toHaveLength(1);
    expect(document.getElementById('wpcollections-custom-css')).toHaveTextContent('p { margin: 0; }');
    expect(document.documentElement).toHaveAttribute('data-color-scheme', 'dark');
    expect(screen.getByTestId('corners')).toHaveTextContent(defaultCorners);
  });

  it('listens to the Appearance page only', async () => {
    await renderPreview();
    const preview = { type: 'wpcollections-preview', theme: { corners: 'round' } };
    sendFrom({ postMessage: vi.fn() }, preview);
    sendFrom(appearancePage, preview, 'https://elsewhere.test');
    sendFrom(appearancePage, { ...preview, type: 'something-else' });
    sendFrom(appearancePage, null);
    expect(screen.getByTestId('corners')).toHaveTextContent(defaultCorners);
  });

  it('keeps the CSS on the page when a message has none', async () => {
    await renderPreview();
    sendFrom(appearancePage, { type: 'wpcollections-preview', theme: { corners: 'round' } });
    expect(document.getElementById('wpcollections-custom-css')).toBeNull();
    expect(screen.getByTestId('corners')).toHaveTextContent(roundCorners);
  });

  it('stops listening once it is gone', async () => {
    const { unmount } = await renderPreview();
    const removeListener = vi.spyOn(window, 'removeEventListener');
    unmount();
    expect(removeListener).toHaveBeenCalledWith('message', expect.any(Function));
  });
});
