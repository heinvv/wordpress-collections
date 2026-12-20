import { createContext, useContext } from 'react';
import type { References, Values } from '../types';

interface FieldContextValue {
  references: References;
  addReference: <Kind extends keyof References>(kind: Kind, id: number, value: References[Kind][string]) => void;
  showsKeys: boolean;
  /** For registered controls: the collection of the entry, and all its values by field id. */
  collection?: string | null;
  values?: Values;
}

const nothing: References = { media: {}, posts: {}, terms: {}, users: {} };

export const FieldContext = createContext<FieldContextValue>({ references: nothing, addReference: () => undefined, showsKeys: false });

export const useFieldContext = (): FieldContextValue => useContext(FieldContext);
