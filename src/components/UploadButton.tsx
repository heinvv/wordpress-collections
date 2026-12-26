import UploadIcon from '@mui/icons-material/FileUploadOutlined';
import Button from '@mui/material/Button';
import { __ } from '@wordpress/i18n';
import { useRef } from 'react';
import type { MediaFile } from '../types';
import { useUploadFiles } from './useUploadFiles';

interface UploadButtonProps {
  kind: 'image' | 'all';
  isMultiple: boolean;
  onUploaded?: (files: MediaFile[]) => void;
  /** The folder of a media folder plugin to upload into. */
  folder?: number;
}

export const UploadButton = ({ kind, isMultiple, onUploaded, folder }: UploadButtonProps) => {
  const input = useRef<HTMLInputElement>(null);
  const { canUpload, start, isPending } = useUploadFiles(kind, onUploaded, folder);
  if (!canUpload) {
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
          start(files);
        }}
      />
      <Button startIcon={<UploadIcon />} loading={isPending} loadingPosition="start" onClick={() => input.current?.click()}>
        {__('Upload', 'collections-dashboard')}
      </Button>
    </>
  );
};
