import { lazy, Suspense, useState } from 'react';
import type { MediaPickerProps } from './MediaPickerDialog';

const MediaPickerDialog = lazy(async () => ({ default: (await import('./MediaPickerDialog')).MediaPickerDialog }));

/** The media picker dialog. Its code loads the first time it opens, not with the page. */
export const MediaPicker = (props: MediaPickerProps) => {
  const [hasOpened, setHasOpened] = useState(props.isOpen);
  if (props.isOpen && !hasOpened) {
    setHasOpened(true);
  }
  return hasOpened ? (
    <Suspense fallback={null}>
      <MediaPickerDialog {...props} />
    </Suspense>
  ) : null;
};
