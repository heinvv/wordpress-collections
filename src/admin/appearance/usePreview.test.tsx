import { renderHook } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { defaultThemeSettings } from '../../design/themes';
import { makeSignIn } from '../../test/adminFixtures';
import { usePreview } from './usePreview';

const makeFrame = () => {
  const postMessage = vi.fn();
  return { frame: { current: { contentWindow: { postMessage } } as unknown as HTMLIFrameElement }, postMessage };
};

const login = makeSignIn();
const previewOf = (css: string | null) => ({ type: 'wpcollections-preview', theme: defaultThemeSettings, css, mode: 'dark', login, loginImage: '/picture.jpg' });

const announceReady = (origin: string, data: unknown) => window.dispatchEvent(new MessageEvent('message', { origin, data }));

describe('usePreview', () => {
  it('sends the theme being chosen to the app in the frame, on this site only', () => {
    const { frame, postMessage } = makeFrame();
    renderHook(() => usePreview(frame, defaultThemeSettings, 'body {}', 'dark', login, '/picture.jpg'));
    expect(postMessage).toHaveBeenCalledWith(previewOf('body {}'), window.location.origin);
  });

  it('sends again when something changes', () => {
    const { frame, postMessage } = makeFrame();
    const { rerender } = renderHook(({ css }) => usePreview(frame, defaultThemeSettings, css, 'dark', login, '/picture.jpg'), { initialProps: { css: 'a {}' as string | null } });
    rerender({ css: null });
    expect(postMessage).toHaveBeenLastCalledWith(previewOf(null), window.location.origin);
  });

  it('sends again when the app in the frame says it is ready', () => {
    const { frame, postMessage } = makeFrame();
    renderHook(() => usePreview(frame, defaultThemeSettings, null, 'dark', login, '/picture.jpg'));
    postMessage.mockClear();

    announceReady(window.location.origin, { type: 'wpcollections-preview-ready' });
    expect(postMessage).toHaveBeenCalledTimes(1);
  });

  it('ignores other messages and other sites', () => {
    const { frame, postMessage } = makeFrame();
    renderHook(() => usePreview(frame, defaultThemeSettings, null, 'dark', login, '/picture.jpg'));
    postMessage.mockClear();

    announceReady('https://elsewhere.test', { type: 'wpcollections-preview-ready' });
    announceReady(window.location.origin, { type: 'something-else' });
    announceReady(window.location.origin, null);
    expect(postMessage).not.toHaveBeenCalled();
  });

  it('stops listening once gone', () => {
    const { frame, postMessage } = makeFrame();
    const { unmount } = renderHook(() => usePreview(frame, defaultThemeSettings, null, 'dark', login, '/picture.jpg'));
    unmount();
    postMessage.mockClear();
    announceReady(window.location.origin, { type: 'wpcollections-preview-ready' });
    expect(postMessage).not.toHaveBeenCalled();
  });

  it('does nothing without a frame', () => {
    const { result } = renderHook(() => usePreview({ current: null }, defaultThemeSettings, null, null, login, null));
    expect(() => result.current()).not.toThrow();
  });
});
