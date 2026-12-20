import { createBrowserRouter } from 'react-router';
import { config } from './api';
import { Loading } from './components/Notices';
import { Shell } from './layout/Shell';
import { MissingPage } from './pages/MissingPage';
import type { ItemKind } from './types';

/*
 * Each page is its own chunk, loaded when it is first opened. The router keeps the current page on screen
 * until the next one has loaded, so moving between pages does not flash.
 */
const itemPage = (kind: ItemKind) => async () => {
  const { ItemPage } = await import('./pages/ItemPage');
  return { element: <ItemPage kind={kind} /> };
};

export const router = createBrowserRouter(
  [
    {
      path: '/',
      element: <Shell />,
      errorElement: <MissingPage />,
      hydrateFallbackElement: <Loading />,
      children: [
        { index: true, lazy: async () => ({ Component: (await import('./pages/HomePage')).HomePage }) },
        { path: 'content/:collection', lazy: async () => ({ Component: (await import('./pages/CollectionPage')).CollectionPage }) },
        { path: 'content/:collection/:id', lazy: itemPage('entry') },
        { path: 'single/:id', lazy: itemPage('single') },
        { path: 'media', lazy: async () => ({ Component: (await import('./pages/MediaPage')).MediaPage }) },
        { path: 'changes', lazy: async () => ({ Component: (await import('./pages/ReviewPage')).ReviewPage }) },
        { path: 'setup', lazy: async () => ({ Component: (await import('./pages/SetupPage')).SetupPage }) },
        { path: 'setup/:name', lazy: async () => ({ Component: (await import('./pages/SetupPage')).SetupPage }) },
        { path: 'appearance', lazy: async () => ({ Component: (await import('./pages/AppearancePage')).AppearancePage }) },
        { path: '*', element: <MissingPage /> },
      ],
    },
  ],
  { basename: config.root },
);
