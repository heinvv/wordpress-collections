import { useEffect, useRef } from 'react';
import { useBlocker } from 'react-router';

/** Stops someone from leaving the page with unsaved changes, in the app and in the browser. */
export const useLeaveGuard = (isDirty: boolean) => {
  const isAllowed = useRef(false);
  const blocker = useBlocker(({ currentLocation, nextLocation }) => isDirty && !isAllowed.current && currentLocation.pathname !== nextLocation.pathname);

  useEffect(() => {
    if (!isDirty) {
      return undefined;
    }
    const warn = (event: BeforeUnloadEvent) => event.preventDefault();
    window.addEventListener('beforeunload', warn);
    return () => window.removeEventListener('beforeunload', warn);
  }, [isDirty]);

  return {
    blocker,
    /** For leaving on purpose, after saving or removing. */
    allow: () => {
      isAllowed.current = true;
    },
  };
};
