import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { renderHook, waitFor } from '@testing-library/react';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it } from 'vitest';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { adminRequest, useAdminChange, useSetup, useSetupCollection, useSetupEntry, type Told } from './adminApi';

let api: FakeApi;
let client: QueryClient;

beforeEach(() => {
  api = fakeApi();
  client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
});

const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>;

describe('admin queries', () => {
  it('reads the setup of a collection by its name, made safe for the address', async () => {
    api.answer('GET /admin/setup/my%20things', 200, { name: 'my things' });
    const { result } = renderHook(() => useSetupCollection('my things'), { wrapper });
    await waitFor(() => expect(result.current.data).toEqual({ name: 'my things' }));
  });

  it('reads no collection without a name, and no entry without an id', () => {
    renderHook(() => (useSetupCollection(''), useSetupEntry('event', null)), { wrapper });
    expect(api.calls).toEqual([]);
  });

  it('reads the fields one entry gets', async () => {
    api.answer('GET /admin/setup/event/entries/3', 200, { id: 3, fields: ['acf:venue'] });
    const { result } = renderHook(() => useSetupEntry('event', 3), { wrapper });
    await waitFor(() => expect(result.current.data?.fields).toEqual(['acf:venue']));
  });

  it('reads everything the screens show again after a change', async () => {
    let reads = 0;
    api.answerWith('GET /admin/setup', () => [200, { path: 'data', url: '', home: '', items: [], reads: ++reads }]);
    api.answer('PUT /admin/setup/address', 200, { message: 'Saved.', kind: 'success' });
    const { result } = renderHook(() => ({ setup: useSetup(), change: useAdminChange((path: string) => adminRequest<Told>('PUT', '/admin/setup/address', { path })) }), { wrapper });
    await waitFor(() => expect(result.current.setup.data).toBeDefined());

    await result.current.change.mutateAsync('content');
    await waitFor(() => expect(reads).toBe(2));
    expect(api.sent('PUT /admin/setup/address')).toEqual([{ path: 'content' }]);
  });
});
