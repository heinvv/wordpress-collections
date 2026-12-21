import ChevronIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import DeleteIcon from '@mui/icons-material/DeleteOutlined';
import OpenIcon from '@mui/icons-material/OpenInNewOutlined';
import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link, useBlocker, useNavigate } from 'react-router';
import { ApiError } from '../api';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { StateTag } from '../components/StateTag';
import { areConditionsMet, withGroupValues } from '../conditions';
import { FieldContext } from '../fields/FieldContext';
import { FieldFrame } from '../fields/FieldFrame';
import { EntryContext } from '../fields/EntryContext';
import { FieldGrid, FormGrid } from '../fields/fields.styles';
import { useStartData } from '../layout/useStartData';
import { useCreateEntry, useDiscard, usePublish, useSaveItem, useTrash } from '../queries';
import type { Field, ItemDetail, References, Values } from '../types';
import { ItemHistory } from './ItemHistory';
import { Actions, Aside, AsideSection, BreakableCode, Columns, Crumbs, Form, FormColumn, FormSection, ItemHeader, ReadOnlyFields } from './ItemPage.styles';

const isSame = (first: unknown, second: unknown): boolean => JSON.stringify(first ?? null) === JSON.stringify(second ?? null);

const isAsideField = (field: Field): boolean =>
  field.placement ? field.placement === 'aside' : field.id === 'core:post_status' || field.id === 'core:featured_image' || field.source === 'taxonomy';

interface FieldSection {
  title: string;
  fields: Field[];
}

const groupIntoSections = (fields: Field[]): FieldSection[] => {
  const sections: FieldSection[] = [];
  const hasSeveralGroups = new Set(fields.filter((field) => field.source === 'acf').map((field) => field.group)).size > 1;
  fields.forEach((field) => {
    const title = field.section || (field.source === 'acf' && hasSeveralGroups ? field.group : field.source === 'meta' ? 'Other fields' : '');
    const last = sections.find((section) => section.title === title);
    if (last) {
      last.fields.push(field);
    } else {
      sections.push({ title, fields: [field] });
    }
  });
  return sections;
};

type Dialog = 'none' | 'discard' | 'trash' | 'conflict';

export const ItemEditor = ({ detail }: { detail: ItemDetail }) => {
  const { canAdminister, collections, siteUrl } = useStartData();
  const navigate = useNavigate();
  const { tell, tellProblem } = useMessages();
  const saveItem = useSaveItem();
  const createEntry = useCreateEntry();
  const publish = usePublish();
  const discard = useDiscard();
  const trash = useTrash();

  const [edits, setEdits] = useState<Values>({});
  const [problems, setProblems] = useState<Record<string, string>>({});
  const [formVersion, setFormVersion] = useState(0);
  const [extraReferences, setExtraReferences] = useState<References>({ media: {}, posts: {}, terms: {}, users: {} });
  const [dialog, setDialog] = useState<Dialog>('none');
  const [conflictText, setConflictText] = useState('');
  const isLeaving = useRef(false);

  const isNew = detail.id === 'new';
  const id = String(detail.id);
  const values = useMemo<Values>(() => ({ ...detail.values, ...edits }), [detail.values, edits]);
  const isDirty = Object.keys(edits).length > 0;
  const isBusy = saveItem.isPending || createEntry.isPending || publish.isPending;
  const collection = collections.find((candidate) => candidate.name === detail.collection);
  const collectionPath = detail.collection ? `/content/${detail.collection}` : '/';
  const currentTitle = String(values['core:post_title'] ?? '') || detail.title;
  const can = detail.can ?? { read: true, edit: true, publish: collection?.canPublish !== false, remove: false };
  const isReadOnly = !can.edit;
  const publishLabel = can.publish ? 'Publish' : 'Send for review';

  const blocker = useBlocker(({ currentLocation, nextLocation }) => isDirty && !isLeaving.current && currentLocation.pathname !== nextLocation.pathname);

  useEffect(() => {
    if (!isDirty) {
      return undefined;
    }
    const warn = (event: BeforeUnloadEvent) => event.preventDefault();
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [isDirty]);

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

  const valuesByKey = useMemo<Values>(
    () => withGroupValues(detail.fields, Object.fromEntries(detail.fields.map((field) => [field.key, values[field.id]]))),
    [detail.fields, values],
  );

  const context = useMemo(
    () => ({
      references: {
        media: { ...detail.references.media, ...extraReferences.media },
        posts: { ...detail.references.posts, ...extraReferences.posts },
        terms: { ...detail.references.terms, ...extraReferences.terms },
        users: { ...detail.references.users, ...extraReferences.users },
      },
      addReference: <Kind extends keyof References>(kind: Kind, referenceId: number, value: References[Kind][string]) =>
        setExtraReferences((current) => ({ ...current, [kind]: { ...current[kind], [referenceId]: value } })),
      showsKeys: canAdminister,
      conditionValues: valuesByKey,
      isReadOnly,
    }),
    [canAdminister, detail.references, extraReferences, valuesByKey, isReadOnly],
  );

  const showProblem = (problem: unknown) => {
    if (problem instanceof ApiError && Object.keys(problem.fields).length > 0) {
      setProblems(problem.fields);
      window.requestAnimationFrame(() => document.querySelector('[role="alert"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' }));
    }
    tellProblem(problem);
  };

  const save = async (): Promise<string | null> => {
    try {
      const saved = isNew
        ? await createEntry.mutateAsync({ collection: detail.collection ?? '', values })
        : isDirty
          ? await saveItem.mutateAsync({ kind: detail.kind, id, values: edits })
          : detail;
      setEdits({});
      setProblems({});
      return String(saved.id);
    } catch (problem) {
      showProblem(problem);
      return null;
    }
  };

  const openSaved = (savedId: string) => {
    if (isNew) {
      isLeaving.current = true;
      void navigate(`${collectionPath}/${savedId}`, { replace: true });
    }
  };

  const saveOnly = async () => {
    const savedId = await save();
    if (savedId) {
      tell('Saved. It is not on the website yet.');
      openSaved(savedId);
    }
  };

  const publishNow = async (overwrite = false) => {
    const savedId = overwrite ? id : await save();
    if (!savedId) {
      return;
    }
    try {
      const [result] = await publish.mutateAsync({ items: [{ kind: detail.kind, id: savedId }], overwrite });
      if (result?.status === 'conflict') {
        setConflictText(result.message ?? '');
        setDialog('conflict');
      } else if (result?.status === 'failed') {
        tellProblem(result.message);
      } else if (result?.status === 'sent') {
        setDialog('none');
        tell('Sent for review. An editor can now publish it.');
        openSaved(savedId);
      } else {
        setDialog('none');
        tell(values['core:post_status'] === 'draft' ? 'Published. This entry is hidden on the website.' : 'On the website now.');
        openSaved(savedId);
      }
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const throwAway = async () => {
    setDialog('none');
    if (isDirty && detail.state === 'unchanged') {
      setEdits({});
      setProblems({});
      setFormVersion((version) => version + 1);
      return;
    }
    try {
      await discard.mutateAsync({ kind: detail.kind, id });
      isLeaving.current = true;
      tell(detail.state === 'new' ? 'Entry removed.' : 'Changes discarded.');
      void navigate(detail.kind === 'single' ? '/' : collectionPath);
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const moveToTrash = async () => {
    setDialog('none');
    try {
      await trash.mutateAsync(id);
      isLeaving.current = true;
      tell('Entry removed. An administrator can bring it back from the WordPress trash.');
      void navigate(collectionPath);
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const visibleFields = detail.fields.filter((field) => areConditionsMet(field.conditions, valuesByKey));
  const asideFields = visibleFields.filter(isAsideField);
  const sections = groupIntoSections(visibleFields.filter((field) => !isAsideField(field)));
  const hasSomethingToPublish = isNew || isDirty || detail.state !== 'unchanged';

  const entryId = !isNew && detail.kind === 'entry' ? Number(detail.id) : null;
  const entryContext = useMemo(() => ({ collection: detail.collection, id: entryId, values }), [detail.collection, entryId, values]);

  const renderField = (field: Field) => (
    <FieldFrame key={field.id} field={field} value={values[field.id]} problem={problems[field.id]} onChange={(value) => change(field.id, value)} />
  );

  return (
    <FieldContext.Provider value={context}>
      <ItemHeader>
        <Crumbs aria-label="Breadcrumb">
          {collection && (
            <>
              <Link to={collectionPath}>{collection.label}</Link>
              <ChevronIcon fontSize="inherit" />
            </>
          )}
          <Typography variant="subtitle2" noWrap>
            {currentTitle}
          </Typography>
          {!isNew && <StateTag state={isDirty && detail.state === 'unchanged' ? 'edited' : detail.state} visible={detail.visible} />}
        </Crumbs>
        <Actions>
          {detail.link && (
            <Button startIcon={<OpenIcon />} href={detail.link} target="_blank" rel="noreferrer">
              View page
            </Button>
          )}
          {!isReadOnly && (
            <>
              {!isNew && (isDirty || detail.state !== 'unchanged') && (
                <Button disabled={isBusy} onClick={() => setDialog('discard')}>
                  Discard
                </Button>
              )}
              <Button disabled={isBusy || !(isNew || isDirty)} loading={saveItem.isPending || createEntry.isPending} onClick={() => void saveOnly()}>
                Save
              </Button>
              <Button variant="contained" disabled={isBusy || !hasSomethingToPublish} loading={publish.isPending} onClick={() => void publishNow()}>
                {publishLabel}
              </Button>
            </>
          )}
        </Actions>
      </ItemHeader>

      <EntryContext.Provider value={entryContext}>
        <Columns key={formVersion}>
          <FormColumn>
            <Form
              noValidate
              onSubmit={(event) => {
                event.preventDefault();
                if (isNew || isDirty) {
                  void saveOnly();
                }
              }}
            >
              <Typography variant="h1">{currentTitle}</Typography>
              {detail.readOnly && <Alert severity="info">{detail.readOnly}</Alert>}
              <ReadOnlyFields disabled={isReadOnly}>
                {sections.map((section) => (
                  <FormSection key={section.title || 'main'}>
                    {section.title && <Typography variant="h2">{section.title}</Typography>}
                    <FormGrid>
                      <div>{section.fields.map(renderField)}</div>
                    </FormGrid>
                  </FormSection>
                ))}
              </ReadOnlyFields>
              <button type="submit" hidden />
            </Form>
          </FormColumn>
          {detail.kind === 'entry' || detail.history.length > 0 ? (
            <Aside aria-label="About this entry">
              {asideFields.length > 0 && (
                <ReadOnlyFields disabled={isReadOnly}>
                  <FieldGrid>{asideFields.map(renderField)}</FieldGrid>
                </ReadOnlyFields>
              )}
              {detail.link && (
                <AsideSection>
                  <Typography variant="h3" component="h2">
                    Web address
                  </Typography>
                  <BreakableCode>{detail.link.replace(siteUrl, '/')}</BreakableCode>
                </AsideSection>
              )}
              {!isNew && <ItemHistory history={detail.history} />}
              {!isNew && detail.kind === 'entry' && detail.state !== 'new' && can.remove && (
                <div>
                  <Button color="error" variant="text" startIcon={<DeleteIcon />} onClick={() => setDialog('trash')}>
                    Remove entry
                  </Button>
                </div>
              )}
            </Aside>
          ) : null}
        </Columns>
      </EntryContext.Provider>

      <ConfirmDialog
        isOpen={dialog === 'discard'}
        title={detail.state === 'new' ? 'Remove this new entry?' : 'Discard your changes?'}
        text={detail.state === 'new' ? 'It was never on the website. Everything you filled in here is removed.' : 'The entry goes back to what is on the website now.'}
        confirmLabel={detail.state === 'new' ? 'Remove entry' : 'Discard changes'}
        isRisky
        onConfirm={() => void throwAway()}
        onCancel={() => setDialog('none')}
      />
      <ConfirmDialog
        isOpen={dialog === 'trash'}
        title={`Remove ${currentTitle}?`}
        text="It disappears from the website right away. An administrator can bring it back from the WordPress trash."
        confirmLabel="Remove entry"
        isRisky
        onConfirm={() => void moveToTrash()}
        onCancel={() => setDialog('none')}
      />
      <ConfirmDialog
        isOpen={dialog === 'conflict'}
        title="Someone changed this in WordPress"
        text={`${conflictText} Publishing replaces that with your version.`}
        confirmLabel="Publish my version"
        onConfirm={() => void publishNow(true)}
        onCancel={() => setDialog('none')}
      />
      <ConfirmDialog
        isOpen={blocker.state === 'blocked'}
        title="Leave without saving?"
        text="Your last changes are not saved yet."
        confirmLabel="Leave"
        cancelLabel="Keep editing"
        isRisky
        onConfirm={() => blocker.proceed?.()}
        onCancel={() => blocker.reset?.()}
      />
    </FieldContext.Provider>
  );
};
