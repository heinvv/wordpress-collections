import { type ContextType, useCallback, useMemo, useState } from 'react';
import { areConditionsMet, withGroupValues } from '../conditions';
import type { EntryContext } from '../fields/EntryContext';
import type { FieldContext } from '../fields/FieldContext';
import type { Field, ItemDetail, References, Values } from '../types';

export const isSame = (first: unknown, second: unknown): boolean => JSON.stringify(first ?? null) === JSON.stringify(second ?? null);

const nothing: References = { media: {}, posts: {}, terms: {}, users: {} };

const mergeReferences = (first: References, second: References): References => ({
  media: { ...first.media, ...second.media },
  posts: { ...first.posts, ...second.posts },
  terms: { ...first.terms, ...second.terms },
  users: { ...first.users, ...second.users },
});

export interface EntryForm {
  /** Every value as the person sees it, changed or not. */
  values: Values;
  /** Only what the person changed since the last save. */
  edits: Values;
  isDirty: boolean;
  /** What is wrong, by field id. */
  problems: Record<string, string>;
  /** The fields whose conditions are met. */
  visibleFields: Field[];
  /** Goes up when the form must start over, because some controls keep a value of their own. */
  version: number;
  change: (fieldId: string, value: unknown) => void;
  /** Sets a value from outside its control, so the control starts over with it. */
  replace: (fieldId: string, value: unknown) => void;
  /** Goes up when the control of one field must start over. */
  fieldVersions: Record<string, number>;
  setProblems: (problems: Record<string, string>) => void;
  /** After saving: the edits are in the entry now. */
  accept: () => void;
  /** Goes back to the values of the entry. */
  reset: () => void;
  fieldContext: ContextType<typeof FieldContext>;
  entryContext: ContextType<typeof EntryContext>;
}

/** The state of the form of one entry or options page: what was changed, what is wrong, what shows. */
export const useEntryForm = (detail: ItemDetail, { isReadOnly, showsKeys }: { isReadOnly: boolean; showsKeys: boolean }): EntryForm => {
  const [edits, setEdits] = useState<Values>({});
  const [problems, setProblems] = useState<Record<string, string>>({});
  const [version, setVersion] = useState(0);
  const [fieldVersions, setFieldVersions] = useState<Record<string, number>>({});
  const [extraReferences, setExtraReferences] = useState<References>(nothing);

  const values = useMemo<Values>(() => ({ ...detail.values, ...edits }), [detail.values, edits]);
  const conditionValues = useMemo<Values>(
    () => withGroupValues(detail.fields, Object.fromEntries(detail.fields.map((field) => [field.key, values[field.id]]))),
    [detail.fields, values],
  );

  const change = useCallback(
    (fieldId: string, value: unknown) => {
      if (isReadOnly) {
        return;
      }
      setEdits((current) => {
        const { [fieldId]: _previous, ...others } = current;
        return isSame(detail.values[fieldId], value) ? others : { ...others, [fieldId]: value };
      });
      setProblems(({ [fieldId]: _solved, ...others }) => others);
    },
    [detail.values, isReadOnly],
  );

  const accept = () => {
    setEdits({});
    setProblems({});
  };

  const fieldContext = useMemo<EntryForm['fieldContext']>(
    () => ({
      references: mergeReferences(detail.references, extraReferences),
      addReference: (kind, id, value) => setExtraReferences((current) => ({ ...current, [kind]: { ...current[kind], [id]: value } })),
      showsKeys,
      conditionValues,
      isReadOnly,
    }),
    [showsKeys, detail.references, extraReferences, conditionValues, isReadOnly],
  );

  const entryId = detail.id !== 'new' && detail.kind === 'entry' ? Number(detail.id) : null;
  const entryContext = useMemo(() => ({ collection: detail.collection, id: entryId, values }), [detail.collection, entryId, values]);

  return {
    values,
    edits,
    isDirty: Object.keys(edits).length > 0,
    problems,
    visibleFields: detail.fields.filter((field) => areConditionsMet(field.conditions, conditionValues)),
    version,
    change,
    replace: (fieldId, value) => {
      change(fieldId, value);
      setFieldVersions((current) => ({ ...current, [fieldId]: (current[fieldId] ?? 0) + 1 }));
    },
    fieldVersions,
    setProblems,
    accept,
    reset: () => {
      accept();
      setVersion((current) => current + 1);
    },
    fieldContext,
    entryContext,
  };
};
