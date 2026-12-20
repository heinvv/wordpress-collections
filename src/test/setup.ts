import '@testing-library/jest-dom/vitest';
import { cleanup } from '@testing-library/react';
import { afterEach, vi } from 'vitest';

// What templates/app.php gives the app; src/api.ts reads it when it loads.
window.wordPressCollections = {
  root: '/data',
  api: 'https://example.test/wp-json/wordpress-collections/v1',
  nonce: 'nonce1234',
  nonceUrl: 'https://example.test/wp-admin/admin-ajax.php?action=rest-nonce',
  signInUrl: '',
  signOutUrl: '',
  editorCss: '/editor.css',
};

afterEach(() => {
  cleanup();
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
});
