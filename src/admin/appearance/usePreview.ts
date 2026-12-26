import { useCallback, useEffect } from 'react';
import type { Mode, ThemeSettings } from '../../design/themes';
import type { SignInSettings } from '../../sign-in/signInConfig';

/** Sends the theme and CSS being chosen to the app in the frame (src/design/AppTheme.tsx), which shows them without saving. */
export const usePreview = (frame: React.RefObject<HTMLIFrameElement | null>, theme: ThemeSettings, css: string | null, mode: Mode | null, login: SignInSettings, loginImage: string | null) => {
  const send = useCallback(() => {
    frame.current?.contentWindow?.postMessage({ type: 'wpcollections-preview', theme, css, mode, login, loginImage }, window.location.origin);
  }, [frame, theme, css, mode, login, loginImage]);
  useEffect(send, [send]);
  useEffect(() => {
    const ready = (event: MessageEvent) => {
      if (event.origin === window.location.origin && (event.data as { type?: string } | null)?.type === 'wpcollections-preview-ready') {
        send();
      }
    };
    window.addEventListener('message', ready);
    return () => window.removeEventListener('message', ready);
  }, [send]);
  return send;
};
