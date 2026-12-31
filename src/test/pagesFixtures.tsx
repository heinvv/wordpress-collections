import type { ReactElement } from 'react';
import { createMemoryRouter, Outlet, RouterProvider, useLocation } from 'react-router';
import { MessageProvider } from '../components/Messages';
import type { MediaFile, StartData } from '../types';
import { renderWithApp } from './render';

export const makeStart = (overrides: Partial<StartData> = {}): StartData => ({
  siteName: 'Choir',
  siteUrl: 'https://example.test/',
  icon: null,
  address: 'https://example.test/data',
  person: { name: 'Nora', email: 'nora@example.test' },
  canAdminister: false,
  permissionsUrl: '',
  setupUrl: '',
  appearanceUrl: '',
  hasAcf: true,
  collections: [{ name: 'event', label: 'Events', singular: 'Event', enabled: true, count: 2, canCreate: true, canPublish: true }],
  singles: [],
  mediaCount: 0,
  waiting: 0,
  uploadLimit: 1048576,
  canUpload: true,
  ...overrides,
});

export const makeFile = (overrides: Partial<MediaFile> = {}): MediaFile => ({
  id: 7,
  title: 'Choir',
  caption: '',
  description: '',
  fileName: 'choir.jpg',
  alt: 'The choir on stage',
  isImage: true,
  mime: 'image/jpeg',
  url: 'https://example.test/choir.jpg',
  thumbnail: 'https://example.test/choir-150.jpg',
  large: 'https://example.test/choir-1024.jpg',
  width: 1200,
  height: 800,
  size: '240 KB',
  ...overrides,
});

export const CurrentAddress = () => {
  const { pathname, search } = useLocation();
  return <output aria-label="Address">{`${pathname}${search}`}</output>;
};

export const renderPage = (path: string, page: ReactElement, { at = path, start = makeStart() }: { at?: string; start?: StartData } = {}) => {
  const router = createMemoryRouter(
    [
      {
        element: (
          <MessageProvider>
            <Outlet context={start} />
            <CurrentAddress />
          </MessageProvider>
        ),
        children: [
          { path, element: page },
          { path: '*', element: <p>Another page</p> },
        ],
      },
    ],
    { initialEntries: [at] },
  );
  return { router, ...renderWithApp(<RouterProvider router={router} />) };
};
