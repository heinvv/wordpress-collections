import { useCallback, useEffect, useState } from 'react';
import { request } from '../api';
import type { ItemDetail } from '../types';

export const EDIT_LOCK_REFRESH_MS = 60_000;

export interface EditingPerson {
  id: number;
  name: string;
}

export const useEditLock = (detail: ItemDetail, isReadOnly: boolean) => {
  const [editing, setEditing] = useState<EditingPerson | null>(null);
  const holdsLocks = detail.kind === 'entry' && detail.id !== 'new' && !isReadOnly;
  const id = String(detail.id);

  const hold = useCallback(
    (takesOver: boolean) =>
      request<{ editing: EditingPerson | null }>('POST', `/items/entry/${id}/editing`, { takeOver: takesOver }).then(
        (answer) => setEditing(answer.editing),
        () => undefined,
      ),
    [id],
  );

  useEffect(() => {
    if (!holdsLocks) {
      return undefined;
    }
    void hold(false);
    const timer = window.setInterval(() => void hold(false), EDIT_LOCK_REFRESH_MS);
    return () => window.clearInterval(timer);
  }, [holdsLocks, hold]);

  return { editing: holdsLocks ? editing : null, takeOver: () => void hold(true) };
};
