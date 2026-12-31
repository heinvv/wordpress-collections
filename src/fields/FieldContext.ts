import { createContext, useContext } from 'react';
import type { References, Values } from '../types';

interface FieldContextValue {
  references: References;
  addReference: <Kind extends keyof References>(kind: Kind, id: number, value: References[Kind][string]) => void;
  showsKeys: boolean;
  conditionValues: Values;
  isReadOnly?: boolean;
}

const nothing: References = { media: {}, posts: {}, terms: {}, users: {} };

export const FieldContext = createContext<FieldContextValue>({ references: nothing, addReference: () => undefined, showsKeys: false, conditionValues: {} });

export const useFieldContext = (): FieldContextValue => useContext(FieldContext);
