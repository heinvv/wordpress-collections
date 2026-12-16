import { createContext, useContext } from 'react';
import type { References } from '../types';

interface FieldContextValue {
  references: References;
  addReference: <Kind extends keyof References>(kind: Kind, id: number, value: References[Kind][string]) => void;
  showsKeys: boolean;
}

const nothing: References = { media: {}, posts: {}, terms: {}, users: {} };

export const FieldContext = createContext<FieldContextValue>({ references: nothing, addReference: () => undefined, showsKeys: false });

export const useFieldContext = (): FieldContextValue => useContext(FieldContext);
