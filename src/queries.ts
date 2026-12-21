import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from './api';
import type { ThemeSettings } from './design/themes';
import type {
  CollectionSchema,
  CollectionSetup,
  EntryList,
  ItemDetail,
  ItemKind,
  MediaFile,
  MediaUse,
  PublishResult,
  ReferenceChoice,
  SetupData,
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
    },
  });
};

export const useCreateEntry = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ collection, values }: { collection: string; values: Values }) =>
      request<ItemDetail>('POST', `/collections/${collection}/entries`, { values }),
    onSuccess: () => void refresh('start', 'entries', 'waiting'),
  });
};

export const usePublish = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ items, overwrite = false }: { items: { kind: ItemKind; id: string }[]; overwrite?: boolean }) =>
      request<PublishResult[]>('POST', '/changes/publish', { items, overwrite }),
    onSuccess: () => refresh('start', 'entries', 'waiting', 'item'),
  });
};

export const useDiscard = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: ({ kind, id }: { kind: ItemKind; id: string }) => request('DELETE', `/changes/${kind}/${id}`),
    onSuccess: () => refresh('start', 'entries', 'waiting'),
  });
};

export const useTrash = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (id: string) => request('DELETE', `/items/entry/${id}`),
    onSuccess: () => refresh('start', 'entries', 'waiting'),
  });
};

export const useChoices = (fieldKey: string, search: string, isOpen: boolean) =>
  useQuery({
    queryKey: ['choices', fieldKey, search],
    queryFn: () => request<ReferenceChoice[]>('GET', `/choices?field=${encodeURIComponent(fieldKey)}&search=${encodeURIComponent(search)}`),
    enabled: isOpen,
    placeholderData: keepPreviousData,
  });

export const useMedia = (kind: 'image' | 'all', search: string, page: number, isOpen = true) =>
  useQuery({
    queryKey: ['media', kind, search, page],
    queryFn: () =>
      request<{ files: MediaFile[]; total: number; pages: number }>(
        'GET',
        `/media?kind=${kind}&search=${encodeURIComponent(search)}&page=${page}`,
      ),
    enabled: isOpen,
    placeholderData: keepPreviousData,
  });

export const useUpload = () => {
  const refresh = useRefresh();
  return useMutation({
    /** post: the entry the files are uploaded from, so they show as "Uploaded to" it. */
    mutationFn: async ({ files, post }: { files: File[]; post?: number | null }) => {
      const uploaded: MediaFile[] = [];
      for (const file of files) {
        const form = new FormData();
        form.append('file', file);
        if (post) {
          form.append('post', String(post));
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

export const useSetup = () => useQuery({ queryKey: ['setup'], queryFn: () => request<SetupData>('GET', '/setup') });

export const useCollectionSetup = (name: string) =>
  useQuery({
    queryKey: ['setup-collection', name],
    queryFn: () => request<CollectionSetup>('GET', `/setup/${name}`),
    refetchOnWindowFocus: false,
  });

export interface AppearanceData {
  theme: unknown;
  css: string;
  canEditCss: boolean;
}

export const useAppearanceSettings = () =>
  useQuery({ queryKey: ['appearance'], queryFn: () => request<AppearanceData>('GET', '/appearance'), refetchOnWindowFocus: false });

export const useSaveAppearance = () => {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (body: { theme: ThemeSettings; css?: string }) => request<AppearanceData>('PUT', '/appearance', body),
    onSuccess: () => refresh('appearance'),
  });
};

export const useSaveSetup = () => {
  const refresh = useRefresh();
  return {
    collection: useMutation({
      mutationFn: ({ name, ...body }: { name: string; enabled: boolean; fields: Record<string, { form: boolean; list: boolean }> }) =>
        request('PUT', `/setup/${name}`, body),
      onSuccess: () => refresh('setup', 'setup-collection', 'start', 'collection', 'entries', 'waiting'),
    }),
    address: useMutation({ mutationFn: (path: string) => request<{ path: string; url: string }>('PUT', '/setup/address', { path }) }),
  };
};
