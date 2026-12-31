import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { act, renderHook, waitFor } from '@testing-library/react';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { on } from './extensions';
import {
  useCreateEntry,
  useDescribeMedia,
  useDiscard,
  useEditImage,
  useEntries,
  useMedia,
  useMediaUsage,
  usePublish,
  useReplaceMedia,
  useSaveItem,
  useTrash,
  useUpload,
} from './queries';
import { fakeApi, type FakeApi } from './test/fakeApi';

let api: FakeApi;
let client: QueryClient;

beforeEach(() => {
  api = fakeApi();
  client = new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } });
});

const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>;
const hook = <Result, Props>(use: (props: Props) => Result, initialProps?: Props) => renderHook(use, { wrapper, initialProps });

const listen = (event: Parameters<typeof on>[0]) => {
  const heard = vi.fn();
  const stop = on(event, heard);
  return { heard, stop };
};

const savedDetail = { kind: 'entry', id: 5, collection: 'event', values: { 'acf:venue': 'Barn' } };

describe('useMedia', () => {
  it('asks only for the filters that are set', async () => {
    api.answer('GET /media?kind=image&search=cat&page=2&month=2026-12&unattached=1&mine=1&folder=7', 200, { files: [], total: 0, pages: 0, months: [], folders: [] });
    const { result } = hook(() => useMedia({ kind: 'image', search: 'cat', month: '2026-12', unattached: true, mine: true, folder: 7 }, 2));
    await waitFor(() => expect(result.current.isSuccess).toBe(true));

    api.answer('GET /media?kind=all&search=&page=1', 200, { files: [], total: 0, pages: 0, months: [], folders: [] });
    const plain = hook(() => useMedia({ kind: 'all', search: '' }, 1));
    await waitFor(() => expect(plain.result.current.isSuccess).toBe(true));
  });

  it('asks nothing while the library is closed', () => {
    hook(() => useMedia({ kind: 'all', search: '' }, 1, false));
    expect(api.calls).toEqual([]);
  });
});

describe('useMediaUsage', () => {
  it('waits for a file to be chosen', async () => {
    const noFile: { id: number | null } = { id: null };
    const { rerender, result } = hook(({ id }: { id: number | null }) => useMediaUsage(id), noFile);
    expect(api.calls).toEqual([]);
    api.answer('GET /media/3/usage', 200, { usedIn: [] });
    rerender({ id: 3 });
    await waitFor(() => expect(result.current.data).toEqual({ usedIn: [] }));
  });
});

describe('useEntries', () => {
  it('keeps the last list while the next page of the same collection loads', async () => {
    api.answer('GET /collections/event/entries?page=1', 200, { entries: ['first'] });
    const { result, rerender } = hook(({ name, query }: { name: string; query: string }) => useEntries(name, query), { name: 'event', query: 'page=1' });
    await waitFor(() => expect(result.current.data).toEqual({ entries: ['first'] }));

    rerender({ name: 'event', query: 'page=2' });
    expect(result.current.data).toEqual({ entries: ['first'] });

    rerender({ name: 'venue', query: 'page=1' });
    expect(result.current.data).toBeUndefined();
  });
});

describe('changing entries', () => {
  it('tells add-ons what was saved and keeps the saved entry', async () => {
    api.answer('PUT /items/entry/5', 200, savedDetail);
    const { heard, stop } = listen('saved');
    const { result } = hook(() => useSaveItem());
    await act(() => result.current.mutateAsync({ kind: 'entry', id: '5', values: { 'acf:venue': 'Barn' } }));
    stop();

    expect(api.sent('PUT /items/entry/5')).toEqual([{ values: { 'acf:venue': 'Barn' } }]);
    expect(heard).toHaveBeenCalledWith({ kind: 'entry', id: '5', collection: 'event', values: { 'acf:venue': 'Barn' } });
    expect(client.getQueryData(['item', 'entry', '5'])).toEqual(savedDetail);
  });

  it('tells add-ons a new entry was created and saved', async () => {
    api.answer('POST /collections/event/entries', 200, { ...savedDetail, id: 9 });
    const created = listen('created');
    const saved = listen('saved');
    const { result } = hook(() => useCreateEntry());
    await act(() => result.current.mutateAsync({ collection: 'event', values: { 'acf:venue': 'Barn' } }));
    created.stop();
    saved.stop();

    const event = { kind: 'entry', id: '9', collection: 'event', values: { 'acf:venue': 'Barn' } };
    expect(created.heard).toHaveBeenCalledWith(event);
    expect(saved.heard).toHaveBeenCalledWith(event);
  });

  it('tells add-ons only about entries that were published or sent for review', async () => {
    api.answer('POST /changes/publish', 200, [
      { kind: 'entry', id: 5, status: 'published' },
      { kind: 'entry', id: 6, status: 'sent' },
      { kind: 'entry', id: 7, status: 'conflict', message: 'Changed in WordPress.' },
    ]);
    const { heard, stop } = listen('published');
    const { result } = hook(() => usePublish());
    await act(() => result.current.mutateAsync({ items: [{ kind: 'entry', id: '5' }] }));
    stop();

    expect(api.sent('POST /changes/publish')).toEqual([{ items: [{ kind: 'entry', id: '5' }], overwrite: false }]);
    expect(heard.mock.calls).toEqual([[{ kind: 'entry', id: '5', status: 'published' }], [{ kind: 'entry', id: '6', status: 'sent' }]]);
  });

  it('tells add-ons about discarded changes and removed entries', async () => {
    api.answer('DELETE /changes/single/settings', 200, { done: true });
    api.answer('DELETE /items/entry/5', 200, { done: true });
    const discarded = listen('discarded');
    const removed = listen('removed');
    const discard = hook(() => useDiscard());
    const trash = hook(() => useTrash());
    await act(() => discard.result.current.mutateAsync({ kind: 'single', id: 'settings' }));
    await act(() => trash.result.current.mutateAsync('5'));
    discarded.stop();
    removed.stop();

    expect(discarded.heard).toHaveBeenCalledWith({ kind: 'single', id: 'settings' });
    expect(removed.heard).toHaveBeenCalledWith({ kind: 'entry', id: '5' });
  });

  it('reads the lists again after a save', async () => {
    api.answer('PUT /items/entry/5', 200, savedDetail);
    api.answer('GET /collections/event/entries?page=1', 200, { entries: [] });
    const list = hook(() => useEntries('event', 'page=1'));
    await waitFor(() => expect(list.result.current.isSuccess).toBe(true));

    const { result } = hook(() => useSaveItem());
    await act(() => result.current.mutateAsync({ kind: 'entry', id: '5', values: {} }));
    await waitFor(() => expect(api.sent('GET /collections/event/entries?page=1')).toHaveLength(2));
  });
});

describe('changing media', () => {
  it('uploads files one at a time, from an entry and into a folder', async () => {
    api.answerWith('POST /media', () => [200, { id: api.calls.length }]);
    const { result } = hook(() => useUpload());
    const files = [new File(['a'], 'a.png'), new File(['b'], 'b.png')];
    const uploaded = await act(() => result.current.mutateAsync({ files, post: 5, folder: 3 }));

    expect(uploaded).toEqual([{ id: 1 }, { id: 2 }]);
    const forms = api.sent('POST /media') as FormData[];
    expect(forms.map((form) => (form.get('file') as File).name)).toEqual(['a.png', 'b.png']);
    expect(forms.map((form) => [form.get('post'), form.get('folder')])).toEqual([
      ['5', '3'],
      ['5', '3'],
    ]);
  });

  it('uploads without an entry or folder when there is none', async () => {
    api.answer('POST /media', 200, { id: 1 });
    const { result } = hook(() => useUpload());
    await act(() => result.current.mutateAsync({ files: [new File(['a'], 'a.png')], post: null }));

    const [form] = api.sent('POST /media') as FormData[];
    expect(form.has('post')).toBe(false);
    expect(form.has('folder')).toBe(false);
  });

  it('sends only the details, not the id, when describing a file', async () => {
    api.answer('PUT /media/4', 200, { id: 4 });
    const { result } = hook(() => useDescribeMedia());
    await act(() => result.current.mutateAsync({ id: 4, alt: 'A cat' }));
    expect(api.sent('PUT /media/4')).toEqual([{ alt: 'A cat' }]);
  });

  it('sends the edit of an image without its id', async () => {
    api.answer('POST /media/4/edit', 200, { id: 4 });
    const { result } = hook(() => useEditImage());
    await act(() => result.current.mutateAsync({ id: 4, rotate: 90, flipH: true, flipV: false, width: 800 }));
    expect(api.sent('POST /media/4/edit')).toEqual([{ rotate: 90, flipH: true, flipV: false, width: 800 }]);
  });

  it('sends the new file when replacing one', async () => {
    api.answer('POST /media/4/file', 200, { id: 4 });
    const { result } = hook(() => useReplaceMedia());
    await act(() => result.current.mutateAsync({ id: 4, file: new File(['new'], 'new.png') }));
    const [form] = api.sent('POST /media/4/file') as FormData[];
    expect((form.get('file') as File).name).toBe('new.png');
  });
});
