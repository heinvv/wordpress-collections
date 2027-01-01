import { useEffect } from 'react';

export const AUTOSAVE_DELAY_MS = 2000;

export const useAutosave = ({ edits, isOn, isBusy, save }: { edits: object; isOn: boolean; isBusy: boolean; save: () => void }) => {
  const hasEdits = Object.keys(edits).length > 0;
  useEffect(() => {
    if (!isOn || isBusy || !hasEdits) {
      return undefined;
    }
    const timer = window.setTimeout(save, AUTOSAVE_DELAY_MS);
    return () => window.clearTimeout(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [edits, isOn, isBusy, hasEdits]);
};
