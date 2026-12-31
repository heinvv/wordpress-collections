import { createContext, useContext } from 'react';
import type { Values } from '../types';

interface EntryContextValue {
  collection: string | null;
  id?: number | null;
  values: Values;
}

export const EntryContext = createContext<EntryContextValue>({ collection: null, id: null, values: {} });

export const useEntryContext = (): EntryContextValue => useContext(EntryContext);
