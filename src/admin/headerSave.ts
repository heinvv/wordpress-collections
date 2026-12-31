import { createContext, useContext, useEffect, useRef } from 'react';

export interface HeaderSave {
  changes: number | boolean;
  isSaving: boolean;
  save: () => void;
  discard?: () => void;
  label?: string;
}

export const HeaderSaveContext = createContext<(save: HeaderSave | null) => void>(() => undefined);

export const useHeaderSave = (state: HeaderSave | null) => {
  const show = useContext(HeaderSaveContext);
  const latestHandlers = useRef(state);
  latestHandlers.current = state;
  const { changes = false, isSaving = false, label } = state ?? {};
  const isShown = state !== null;
  const canDiscard = state?.discard !== undefined;
  useEffect(() => {
    show(isShown ? { changes, isSaving, label, save: () => latestHandlers.current?.save(), discard: canDiscard ? () => latestHandlers.current?.discard?.() : undefined } : null);
  }, [show, isShown, changes, isSaving, label, canDiscard]);
  useEffect(() => () => show(null), [show]);
};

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
