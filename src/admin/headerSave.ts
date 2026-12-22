import { createContext, useContext, useEffect, useRef } from 'react';

/** What the screen's header shows about unsaved changes, and what its buttons do. */
export interface HeaderSave {
  /** Unsaved: true, or how many parts are; 0 or false when everything is saved. */
  changes: number | boolean;
  isSaving: boolean;
  save: () => void;
  /** Puts the saved values back; without it there is no Discard button. */
  discard?: () => void;
  /** The Save button's words, such as "Save setup". */
  label?: string;
}

export const HeaderSaveContext = createContext<(save: HeaderSave | null) => void>(() => undefined);

/**
 * Puts a screen's Save in the sticky header (AdminScreen), with its state; null for none. The
 * latest handlers are always called, without the header drawing again for each new function.
 */
export const useHeaderSave = (state: HeaderSave | null) => {
  const show = useContext(HeaderSaveContext);
  const handlers = useRef(state);
  handlers.current = state;
  const { changes = false, isSaving = false, label } = state ?? {};
  const isShown = state !== null;
  const canDiscard = state?.discard !== undefined;
  useEffect(() => {
    show(isShown ? { changes, isSaving, label, save: () => handlers.current?.save(), discard: canDiscard ? () => handlers.current?.discard?.() : undefined } : null);
  }, [show, isShown, changes, isSaving, label, canDiscard]);
  useEffect(() => () => show(null), [show]);
};

/** Asks before leaving the page while something is not saved, as wp-admin's own screens do. */
export const useWarnBeforeLeaving = (isDirty: boolean) => {
  useEffect(() => {
    if (!isDirty) {
      return undefined;
    }
    const warn = (event: BeforeUnloadEvent) => event.preventDefault();
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [isDirty]);
};
