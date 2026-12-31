import { configure, screen, waitFor } from '@testing-library/react';
import { RouterProvider } from 'react-router';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { router } from './router';
import { fakeApi, type FakeApi } from './test/fakeApi';
import { makeStart } from './test/layoutFixtures';
import { renderWithApp } from './test/render';

const slowFirstRenderTimeout = 5000;
configure({ asyncUtilTimeout: slowFirstRenderTimeout });

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  vi.stubGlobal('scrollTo', vi.fn());
  api.answer('GET /start', 200, makeStart());
});

const open = async (path: string) => {
  renderWithApp(<RouterProvider router={router} />);
  await router.navigate(path);
};

describe('router', () => {
  it('opens the first collection under the app’s own address in WordPress', async () => {
    await open('/');
    await waitFor(() => expect(window.location.pathname).toBe('/data/content/event'));
    expect(router.basename).toBe('/data');
  });

  it('says there is nothing at an unknown address', async () => {
    await open('/nowhere');
    expect(await screen.findByText('Nothing here')).toBeInTheDocument();
  });

  it('opens a collection, an entry, an options page, the media and the review', async () => {
    await open('/content/event');
    await waitFor(() => expect(api.routes()).toContain('GET /collections/event'));
    await router.navigate('/content/event/5');
    await waitFor(() => expect(api.routes()).toContain('GET /items/entry/5'));
    await router.navigate('/single/contact');
    await waitFor(() => expect(api.routes()).toContain('GET /items/single/contact'));
    await router.navigate('/media');
    await waitFor(() => expect(api.routes().some((route) => route.startsWith('GET /media?'))).toBe(true));
    await router.navigate('/changes');
    await waitFor(() => expect(api.routes()).toContain('GET /changes'));
  });
});
