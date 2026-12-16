import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { request } from './api';
import type {
  CollectionSchema,
  CollectionSetup,
  EntryList,
  ItemDetail,
  ItemKind,
  MediaFile,
  Person,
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
    mutationFn: async (files: File[]) => {
      const uploaded: MediaFile[] = [];
      for (const file of files) {
        const form = new FormData();
        form.append('file', file);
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
    mutationFn: ({ id, alt }: { id: number; alt: string }) => request<MediaFile>('PUT', `/media/${id}`, { alt }),
    onSuccess: () => refresh('media'),
  });
};

export const usePeople = () => useQuery({ queryKey: ['people'], queryFn: () => request<Person[]>('GET', '/people') });

export const usePeopleSearch = (search: string, isOpen: boolean) =>
  useQuery({
    queryKey: ['people-search', search],
    queryFn: () => request<Person[]>('GET', `/people/search?search=${encodeURIComponent(search)}`),
    enabled: isOpen,
    placeholderData: keepPreviousData,
  });

export const usePeopleChange = () => {
  const refresh = useRefresh();
  const onSuccess = () => refresh('people', 'people-search');
  return {
    connect: useMutation({ mutationFn: (id: number) => request<Person>('POST', '/people/connect', { id }), onSuccess }),
    invite: useMutation({
      mutationFn: (person: { name: string; email: string }) => request<Person>('POST', '/people/invite', person),
      onSuccess,
    }),
    disconnect: useMutation({ mutationFn: (id: number) => request('DELETE', `/people/${id}`), onSuccess }),
  };
};

export const useSetup = () => useQuery({ queryKey: ['setup'], queryFn: () => request<SetupData>('GET', '/setup') });

export const useCollectionSetup = (name: string) =>
  useQuery({
    queryKey: ['setup-collection', name],
    queryFn: () => request<CollectionSetup>('GET', `/setup/${name}`),
    refetchOnWindowFocus: false,
  });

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
