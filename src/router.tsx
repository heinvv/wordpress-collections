import { createBrowserRouter } from 'react-router';
import { config } from './api';
import { Loading } from './components/Notices';
import { Shell } from './layout/Shell';
import { MissingPage } from './pages/MissingPage';
import type { ItemKind } from './types';

const lazyLoadedItemPage = (kind: ItemKind) => async () => {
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
        { path: 'content/:collection/:id', lazy: lazyLoadedItemPage('entry') },
        { path: 'single/:id', lazy: lazyLoadedItemPage('single') },
        { path: 'media', lazy: async () => ({ Component: (await import('./pages/MediaPage')).MediaPage }) },
        { path: 'changes', lazy: async () => ({ Component: (await import('./pages/ReviewPage')).ReviewPage }) },
        { path: '*', element: <MissingPage /> },
      ],
    },
  ],
  { basename: config.root },
);
