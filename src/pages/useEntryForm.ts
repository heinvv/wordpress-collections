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
  values: Values;
  edits: Values;
  isDirty: boolean;
  problems: Record<string, string>;
  visibleFields: Field[];
  version: number;
  change: (fieldId: string, value: unknown) => void;
  replace: (fieldId: string, value: unknown) => void;
  fieldVersions: Record<string, number>;
  setProblems: (problems: Record<string, string>) => void;
  accept: () => void;
  acceptSaved: (sent: Values) => void;
  reset: () => void;
  fieldContext: ContextType<typeof FieldContext>;
  entryContext: ContextType<typeof EntryContext>;
}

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
    acceptSaved: (sent) => {
      const isStillAsSent = ([fieldId, value]: [string, unknown]) => fieldId in sent && isSame(value, sent[fieldId]);
      setEdits((current) => Object.fromEntries(Object.entries(current).filter((edit) => !isStillAsSent(edit))));
      setProblems((current) => Object.fromEntries(Object.entries(current).filter(([fieldId]) => !(fieldId in sent))));
    },
    reset: () => {
      accept();
      setVersion((current) => current + 1);
    },
    fieldContext,
    entryContext,
  };
};
