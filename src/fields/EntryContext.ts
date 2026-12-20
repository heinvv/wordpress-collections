import { createContext, useContext } from 'react';
import type { Values } from '../types';

/** The entry being edited, for registered controls: its collection, and all its values by field id. */
interface EntryContextValue {
  collection: string | null;
  values: Values;
}

export const EntryContext = createContext<EntryContextValue>({ collection: null, values: {} });

export const useEntryContext = (): EntryContextValue => useContext(EntryContext);
