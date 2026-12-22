import UploadIcon from '@mui/icons-material/FileUploadOutlined';
import Button from '@mui/material/Button';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useRef } from 'react';
import { useEntryContext } from '../fields/EntryContext';
import { useStartData } from '../layout/useStartData';
import { useUpload } from '../queries';
import type { MediaFile } from '../types';
import { useMessages } from './Messages';

interface UploadButtonProps {
  kind: 'image' | 'all';
  isMultiple: boolean;
  onUploaded?: (files: MediaFile[]) => void;
}

export const UploadButton = ({ kind, isMultiple, onUploaded }: UploadButtonProps) => {
  const input = useRef<HTMLInputElement>(null);
  const upload = useUpload();
  const { tell, tellProblem } = useMessages();
  const { canUpload } = useStartData();
  // Uploads from an entry are attached to it, so they show as "Uploaded to" it, as in WordPress.
  const { id: post } = useEntryContext();
  if (canUpload === false) {
    return null;
  }
  return (
    <>
      <input
        ref={input}
        type="file"
        hidden
        multiple={isMultiple}
        accept={kind === 'image' ? 'image/*' : undefined}
        onChange={(event) => {
          const files = [...(event.target.files ?? [])];
          event.target.value = '';
          if (files.length > 0) {
            upload.mutate({ files, post }, {
              onSuccess: (uploaded) => {
                tell(uploaded.length === 1 ? __('File uploaded', 'collections-dashboard') : sprintf(/* translators: %d: the number of files */ _n('%d file uploaded', '%d files uploaded', uploaded.length, 'collections-dashboard'), uploaded.length));
                onUploaded?.(uploaded);
              },
              onError: tellProblem,
            });
          }
        }}
      />
      <Button startIcon={<UploadIcon />} loading={upload.isPending} loadingPosition="start" onClick={() => input.current?.click()}>
        {__('Upload', 'collections-dashboard')}
      </Button>
    </>
  );
};
