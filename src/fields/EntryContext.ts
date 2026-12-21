import { createContext, useContext } from 'react';
import type { Values } from '../types';

/** The entry being edited, for registered controls: its collection, its id, and all its values by field id. */
interface EntryContextValue {
  collection: string | null;
  /** The saved entry's id. Null for a new entry and for singles. */
  id?: number | null;
  values: Values;
}

export const EntryContext = createContext<EntryContextValue>({ collection: null, id: null, values: {} });

export const useEntryContext = (): EntryContextValue => useContext(EntryContext);
