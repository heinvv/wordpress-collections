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
  folder?: number;
  children: ReactNode;
}

const carriesFiles = (event: DragEvent) => event.dataTransfer.types.includes('Files');

export const DropZone = ({ kind, isMultiple = true, onUploaded, folder, children }: DropZoneProps) => {
  const { canUpload, start } = useUploadFiles(kind, onUploaded, folder);
  const [isOver, setIsOver] = useState(false);
  const dragEnterCountIncludingChildren = useRef(0);
  if (!canUpload) {
    return <>{children}</>;
  }
  return (
    <DropArea
      isOver={isOver}
      onDragEnter={(event) => {
        if (carriesFiles(event)) {
          dragEnterCountIncludingChildren.current += 1;
          setIsOver(true);
        }
      }}
      onDragLeave={(event) => {
        if (carriesFiles(event)) {
          dragEnterCountIncludingChildren.current = Math.max(0, dragEnterCountIncludingChildren.current - 1);
          setIsOver(dragEnterCountIncludingChildren.current > 0);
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
        dragEnterCountIncludingChildren.current = 0;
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
