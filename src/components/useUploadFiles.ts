import { __, _n, sprintf } from '@wordpress/i18n';
import { useEntryContext } from '../fields/EntryContext';
import { useStartData } from '../layout/useStartData';
import { useUpload } from '../queries';
import type { MediaFile } from '../types';
import { useMessages } from './Messages';

/**
 * Uploads files chosen with the Upload button or dropped on the page, and says how it went.
 * Uploads from an entry are attached to it, so they show as "Uploaded to" it, as in WordPress.
 */
export const useUploadFiles = (kind: 'image' | 'all', onUploaded?: (files: MediaFile[]) => void, folder?: number) => {
  const upload = useUpload();
  const { tell, tellProblem } = useMessages();
  const { canUpload } = useStartData();
  const { id: post } = useEntryContext();
  const start = (chosen: File[]) => {
    const files = kind === 'image' ? chosen.filter((file) => file.type.startsWith('image/')) : chosen;
    if (files.length < chosen.length) {
      tellProblem(__('Only images can go here. The other files were not uploaded.', 'collections-dashboard'));
    }
    if (files.length === 0) {
      return;
    }
    upload.mutate(
      { files, post, folder },
      {
        onSuccess: (uploaded) => {
          tell(uploaded.length === 1 ? __('File uploaded', 'collections-dashboard') : sprintf(/* translators: %d: the number of files */ _n('%d file uploaded', '%d files uploaded', uploaded.length, 'collections-dashboard'), uploaded.length));
          onUploaded?.(uploaded);
        },
        onError: tellProblem,
      },
    );
  };
  return { canUpload: canUpload !== false, start, isPending: upload.isPending };
};
