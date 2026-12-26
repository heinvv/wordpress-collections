import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { useNavigate } from 'react-router';
import { ApiError } from '../api';
import { useMessages } from '../components/Messages';
import { runChecks } from '../extensions';
import { useCreateEntry, useDiscard, usePublish, useSaveItem, useTrash } from '../queries';
import type { ItemDetail } from '../types';
import type { EntryForm } from './useEntryForm';
import { useLeaveGuard } from './useLeaveGuard';

/** What the person is asked to confirm. */
type Question = 'none' | 'discard' | 'trash' | 'conflict';

const scrollToFirstProblem = () =>
  window.requestAnimationFrame(() => document.querySelector('[role="alert"]')?.scrollIntoView({ block: 'center', behavior: 'smooth' }));

/** Saves, publishes, discards and removes an entry, and tells the person how it went. */
export const useEntryActions = (detail: ItemDetail, form: EntryForm) => {
  const navigate = useNavigate();
  const { tell, tellProblem } = useMessages();
  const saveItem = useSaveItem();
  const createEntry = useCreateEntry();
  const publishItem = usePublish();
  const discardItem = useDiscard();
  const trashEntry = useTrash();
  const guard = useLeaveGuard(form.isDirty);

  const [question, setQuestion] = useState<Question>('none');
  const [conflictText, setConflictText] = useState('');

  const isNew = detail.id === 'new';
  const id = String(detail.id);
  const collectionPath = detail.collection ? `/content/${detail.collection}` : '/';
  const closeQuestion = () => setQuestion('none');

  const showProblem = (problem: unknown) => {
    if (problem instanceof ApiError && Object.keys(problem.fields).length > 0) {
      form.setProblems(problem.fields);
      scrollToFirstProblem();
    }
    tellProblem(problem);
  };

  /** Returns the id of the saved entry, or null when it could not be saved. */
  const store = async (): Promise<string | null> => {
    // Checks from add-ons (wpCollections.registerCheck) first; the server checks again.
    const problems = runChecks(form.values, { kind: detail.kind, id, collection: detail.collection, isNew });
    if (Object.keys(problems).length > 0) {
      form.setProblems(problems);
      scrollToFirstProblem();
      tellProblem(__('Some fields need your attention.', 'collections-dashboard'));
      return null;
    }
    try {
      const saved = isNew
        ? await createEntry.mutateAsync({ collection: detail.collection ?? '', values: form.values })
        : form.isDirty
          ? await saveItem.mutateAsync({ kind: detail.kind, id, values: form.edits })
          : detail;
      form.accept();
      return String(saved.id);
    } catch (problem) {
      showProblem(problem);
      return null;
    }
  };

  const openSaved = (savedId: string) => {
    if (isNew) {
      guard.allow();
      void navigate(`${collectionPath}/${savedId}`, { replace: true });
    }
  };

  const save = async () => {
    const savedId = await store();
    if (savedId) {
      tell(__('Saved. It is not on the website yet.', 'collections-dashboard'));
      openSaved(savedId);
    }
  };

  const publish = async (overwrite = false) => {
    const savedId = overwrite ? id : await store();
    if (!savedId) {
      return;
    }
    try {
      const [result] = await publishItem.mutateAsync({ items: [{ kind: detail.kind, id: savedId }], overwrite });
      if (result?.status === 'conflict') {
        setConflictText(result.message ?? '');
        setQuestion('conflict');
        return;
      }
      if (result?.status === 'failed') {
        tellProblem(result.message);
        return;
      }
      closeQuestion();
      if (result?.status === 'sent') {
        tell(__('Sent for review. An editor can now publish it.', 'collections-dashboard'));
      } else {
        tell(form.values['core:post_status'] === 'draft' ? __('Published. This entry is hidden on the website.', 'collections-dashboard') : __('On the website now.', 'collections-dashboard'));
      }
      openSaved(savedId);
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const discard = async () => {
    closeQuestion();
    if (form.isDirty && detail.state === 'unchanged') {
      form.reset();
      return;
    }
    try {
      await discardItem.mutateAsync({ kind: detail.kind, id });
      guard.allow();
      tell(detail.state === 'new' ? __('Entry removed.', 'collections-dashboard') : __('Changes discarded.', 'collections-dashboard'));
      void navigate(detail.kind === 'single' ? '/' : collectionPath);
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const trash = async () => {
    closeQuestion();
    try {
      await trashEntry.mutateAsync(id);
      guard.allow();
      tell(__('Entry removed. An administrator can bring it back from the WordPress trash.', 'collections-dashboard'));
      void navigate(collectionPath);
    } catch (problem) {
      tellProblem(problem);
    }
  };

  const isSaving = saveItem.isPending || createEntry.isPending;
  const isPublishing = publishItem.isPending;

  return {
    save,
    publish,
    discard,
    trash,
    isSaving,
    isPublishing,
    isBusy: isSaving || isPublishing,
    question,
    conflictText,
    ask: setQuestion,
    closeQuestion,
    /** Set while the person is asked whether to leave without saving. */
    blocker: guard.blocker,
  };
};

export type EntryActions = ReturnType<typeof useEntryActions>;
