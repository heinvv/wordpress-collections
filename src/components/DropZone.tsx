import UploadIcon from '@mui/icons-material/FileUploadOutlined';
import { __ } from '@wordpress/i18n';
import { useRef, useState, type DragEvent, type ReactNode } from 'react';
import type { MediaFile } from '../types';
import { DropArea, DropHint } from './DropZone.styles';
import { useUploadFiles } from './useUploadFiles';

interface DropZoneProps {
  kind: 'image' | 'all';
  isMultiple?: boolean;
  onUploaded?: (files: MediaFile[]) => void;
  /** The folder of a media folder plugin to upload into. */
  folder?: number;
  children: ReactNode;
}

const carriesFiles = (event: DragEvent) => event.dataTransfer.types.includes('Files');

/** Files dragged from the computer onto this area are uploaded, as with the Upload button. */
export const DropZone = ({ kind, isMultiple = true, onUploaded, folder, children }: DropZoneProps) => {
  const { canUpload, start } = useUploadFiles(kind, onUploaded, folder);
  const [isOver, setIsOver] = useState(false);
  // Entering a child fires dragleave on the parent: count, so the hint does not flicker.
  const depth = useRef(0);
  if (!canUpload) {
    return <>{children}</>;
  }
  return (
    <DropArea
      isOver={isOver}
      onDragEnter={(event) => {
        if (carriesFiles(event)) {
          depth.current += 1;
          setIsOver(true);
        }
      }}
      onDragLeave={(event) => {
        if (carriesFiles(event)) {
          depth.current = Math.max(0, depth.current - 1);
          setIsOver(depth.current > 0);
        }
      }}
      onDragOver={(event) => {
        if (carriesFiles(event)) {
          event.preventDefault();
          event.dataTransfer.dropEffect = 'copy';
        }
      }}
      onDrop={(event) => {
        if (!carriesFiles(event)) {
          return;
        }
        event.preventDefault();
        depth.current = 0;
        setIsOver(false);
        const files = [...event.dataTransfer.files];
        start(isMultiple ? files : files.slice(0, 1));
      }}
    >
      {children}
      {isOver && (
        <DropHint aria-hidden>
          <UploadIcon />
          {kind === 'image' ? __('Drop images to upload', 'collections-dashboard') : __('Drop files to upload', 'collections-dashboard')}
        </DropHint>
      )}
    </DropArea>
  );
};
