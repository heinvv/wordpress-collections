import type { ReactElement } from 'react';
import { createMemoryRouter, Outlet, RouterProvider } from 'react-router';
import { MessageProvider } from '../components/Messages';
import type { MediaFile, StartData } from '../types';
import { renderWithApp } from './render';

export const makeMediaFile = (overrides: Partial<MediaFile> = {}): MediaFile => ({
  id: 1,
  title: 'Sunset',
  fileName: 'sunset.jpg',
  alt: 'A sunset',
  isImage: true,
  mime: 'image/jpeg',
  url: 'https://example.test/sunset.jpg',
  thumbnail: 'https://example.test/sunset-150.jpg',
  large: 'https://example.test/sunset-1024.jpg',
  width: 1200,
  height: 800,
  bytes: 200000,
  size: '195 KB',
  ...overrides,
});

export const mediaPage = (files: MediaFile[], pages = 1) => ({ files, total: files.length, pages, months: [], folders: [] });

export const renderInApp = (ui: ReactElement, start: Partial<StartData> = {}) => {
  const router = createMemoryRouter(
    [
      {
        element: (
          <MessageProvider>
            <Outlet context={{ canUpload: true, ...start }} />
          </MessageProvider>
        ),
        children: [{ path: '*', element: ui }],
      },
    ],
    { initialEntries: ['/'] },
  );
  return renderWithApp(<RouterProvider router={router} />);
};

export const imageFile = (name = 'photo.png') => new File(['image bytes'], name, { type: 'image/png' });
export const textFile = (name = 'notes.txt') => new File(['some words'], name, { type: 'text/plain' });
