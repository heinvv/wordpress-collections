import { createBrowserRouter } from 'react-router';
import { config } from './api';
import { Shell } from './layout/Shell';
import { AppearancePage } from './pages/AppearancePage';
import { CollectionPage } from './pages/CollectionPage';
import { HomePage } from './pages/HomePage';
import { ItemPage } from './pages/ItemPage';
import { MediaPage } from './pages/MediaPage';
import { MissingPage } from './pages/MissingPage';
import { ReviewPage } from './pages/ReviewPage';
import { SetupPage } from './pages/SetupPage';

export const router = createBrowserRouter(
  [
    {
      path: '/',
      element: <Shell />,
      errorElement: <MissingPage />,
      children: [
        { index: true, element: <HomePage /> },
        { path: 'content/:collection', element: <CollectionPage /> },
        { path: 'content/:collection/:id', element: <ItemPage kind="entry" /> },
        { path: 'single/:id', element: <ItemPage kind="single" /> },
        { path: 'media', element: <MediaPage /> },
        { path: 'changes', element: <ReviewPage /> },
        { path: 'setup', element: <SetupPage /> },
        { path: 'setup/:name', element: <SetupPage /> },
        { path: 'appearance', element: <AppearancePage /> },
        { path: '*', element: <MissingPage /> },
      ],
    },
  ],
  { basename: config.root },
);
