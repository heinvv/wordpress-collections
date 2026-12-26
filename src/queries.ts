import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from './api';
import { emit } from './extensions';
import type {
  CollectionSchema,
  EntryList,
  ItemDetail,
  ItemKind,
  MediaFile,
  MediaFolder,
  MediaUse,
  PublishResult,
  ReferenceChoice,
  StartData,
  Values,
  WaitingItem,
} from './types';

export const useStart = () => useQuery({ queryKey: ['start'], queryFn: () => request<StartData>('GET', '/start') });

export const useCollection = (name: string) =>
  useQuery({ queryKey: ['collection', name], queryFn: () => request<CollectionSchema>('GET', `/collections/${name}`) });

export const useEntries = (name: string, query: string) =>
  useQuery({
    queryKey: ['entries', name, query],
    queryFn: () => request<EntryList>('GET', `/collections/${name}/entries?${query}`),
    placeholderData: (previous, previousQuery) => (previousQuery?.queryKey[1] === name ? previous : undefined),
  });

export const useItem = (kind: ItemKind, id: string) =>
  useQuery({
    queryKey: ['item', kind, id],
    queryFn: () => request<ItemDetail>('GET', `/items/${kind}/${id}`),
    refetchOnWindowFocus: false,
    staleTime: 0,
    gcTime: 0,
  });

export const useWaiting = () => useQuery({ queryKey: ['waiting'], queryFn: () => request<WaitingItem[]>('GET', '/changes') });

const useRefresh = () => {
  const queryClient = useQueryClient();
  return (...keys: string[]) => Promise.all(keys.map((key) => queryClient.invalidateQueries({ queryKey: [key] })));
};

export const useSaveItem = () => {
  const queryClient = useQueryClient();
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ kind, id, values }: { kind: ItemKind; id: string; values: Values }) =>
      request<ItemDetail>('PUT', `/items/${kind}/${id}`, { values }),
    onSuccess: (detail, { kind, id }) => {
      queryClient.setQueryData(['item', kind, id], detail);
      void refresh('start', 'entries', 'waiting');
      emit('saved', { kind, id, collection: detail.collection, values: detail.values });
    },
  });
};

export const useCreateEntry = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ collection, values }: { collection: string; values: Values }) =>
      request<ItemDetail>('POST', `/collections/${collection}/entries`, { values }),
    onSuccess: (detail, { collection }) => {
      void refresh('start', 'entries', 'waiting');
      const event = { kind: 'entry' as const, id: String(detail.id), collection, values: detail.values };
      emit('created', event);
      emit('saved', event);
    },
  });
};

export const usePublish = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ items, overwrite = false }: { items: { kind: ItemKind; id: string }[]; overwrite?: boolean }) =>
      request<PublishResult[]>('POST', '/changes/publish', { items, overwrite }),
    onSuccess: (results) => {
      results.forEach(({ kind, id, status }) => (status === 'published' || status === 'sent') && emit('published', { kind, id: String(id), status }));
      return refresh('start', 'entries', 'waiting', 'item');
    },
  });
};

export const useDiscard = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ kind, id }: { kind: ItemKind; id: string }) => request('DELETE', `/changes/${kind}/${id}`),
    onSuccess: (_result, { kind, id }) => {
      emit('discarded', { kind, id });
      return refresh('start', 'entries', 'waiting');
    },
  });
};

export const useTrash = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (id: string) => request('DELETE', `/items/entry/${id}`),
    onSuccess: (_result, id) => {
      emit('removed', { kind: 'entry', id });
      return refresh('start', 'entries', 'waiting');
    },
  });
};

export const useChoices = (fieldKey: string, search: string, isOpen: boolean) =>
  useQuery({
    queryKey: ['choices', fieldKey, search],
    queryFn: () => request<ReferenceChoice[]>('GET', `/choices?field=${encodeURIComponent(fieldKey)}&search=${encodeURIComponent(search)}`),
    enabled: isOpen,
    placeholderData: keepPreviousData,
  });

/** What the media library is filtered by, as in WordPress's own. */
export interface MediaFilters {
  kind: MediaKindFilter;
  search: string;
  /** Such as 2026-12, or '' for all dates. */
  month?: string;
  /** Only files not uploaded to an entry. */
  unattached?: boolean;
  /** Only files the person uploaded. */
  mine?: boolean;
  /** A folder of a media folder plugin, with its subfolders. */
  folder?: number;
}

export type MediaKindFilter = 'all' | 'image' | 'video' | 'audio' | 'document';

export const useMedia = (filters: MediaFilters, page: number, isOpen = true) =>
  useQuery({
    queryKey: ['media', filters, page],
    queryFn: () => {
      const query = new URLSearchParams({ kind: filters.kind, search: filters.search, page: String(page) });
      if (filters.month) {
        query.set('month', filters.month);
      }
      if (filters.unattached) {
        query.set('unattached', '1');
      }
      if (filters.mine) {
        query.set('mine', '1');
      }
      if (filters.folder) {
        query.set('folder', String(filters.folder));
      }
      return request<{ files: MediaFile[]; total: number; pages: number; months: string[]; folders: MediaFolder[] }>('GET', `/media?${query}`);
    },
    enabled: isOpen,
    placeholderData: keepPreviousData,
  });

export const useUpload = () => {
  const refresh = useRefresh();
  return useMutation({
    /** post: the entry the files are uploaded from, so they show as "Uploaded to" it. */
    mutationFn: async ({ files, post, folder }: { files: File[]; post?: number | null; folder?: number }) => {
      const uploaded: MediaFile[] = [];
      for (const file of files) {
        const form = new FormData();
        form.append('file', file);
        if (post) {
          form.append('post', String(post));
        }
        if (folder) {
          form.append('folder', String(folder));
        }
        uploaded.push(await request<MediaFile>('POST', '/media', form));
      }
      return uploaded;
    },
    onSettled: () => void refresh('media', 'start'),
  });
};

export const useDescribeMedia = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ id, ...details }: { id: number; title?: string; caption?: string; description?: string; alt?: string }) =>
      request<MediaFile>('PUT', `/media/${id}`, details),
    onSuccess: () => refresh('media'),
  });
};

/** Removes several files; those still used, or that the person may not remove, are kept, with why. */
export const useRemoveMediaFiles = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (ids: number[]) => request<{ removed: number[]; kept: { id: number; fileName: string; reason: string }[] }>('POST', '/media/remove', { ids }),
    onSuccess: () => refresh('media', 'start'),
  });
};

/** Puts files in a folder of the media folder plugin, or in none with 0. */
export const useMoveToFolder = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ ids, folder }: { ids: number[]; folder: number }) => request<{ moved: number[] }>('POST', '/media/folder', { ids, folder }),
    onSuccess: () => refresh('media'),
  });
};

/** Turns, mirrors, crops or scales an image; the original is kept. */
export const useEditImage = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ id, ...edit }: { id: number; rotate: number; flipH: boolean; flipV: boolean; crop?: { x: number; y: number; width: number; height: number }; width?: number }) =>
      request<MediaFile>('POST', `/media/${id}/edit`, edit),
    onSuccess: () => refresh('media', 'item'),
  });
};

/** Brings back an image as it was uploaded. */
export const useRestoreImage = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (id: number) => request<MediaFile>('POST', `/media/${id}/restore`),
    onSuccess: () => refresh('media', 'item'),
  });
};

export const useMediaUsage = (id: number | null) =>
  useQuery({
    queryKey: ['media-usage', id],
    queryFn: () => request<{ usedIn: MediaUse[] }>('GET', `/media/${id}/usage`),
    enabled: id !== null,
  });

export const useDeleteMedia = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (id: number) => request<{ done: boolean }>('DELETE', `/media/${id}`),
    onSuccess: () => refresh('media', 'start'),
  });
};

export const useReplaceMedia = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ id, file }: { id: number; file: File }) => {
      const form = new FormData();
      form.append('file', file);
      return request<MediaFile>('POST', `/media/${id}/file`, form);
    },
    onSuccess: () => refresh('media', 'item'),
  });
};
