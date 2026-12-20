import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import { useEffect, useState } from 'react';
import { useMedia } from '../queries';
import type { MediaFile } from '../types';
import { MediaGrid } from './MediaGrid';
import { Empty, Loading, Problem } from './Notices';
import { Grow, PageTop } from './Page.styles';
import { SearchInput } from './SearchInput';
import { UploadButton } from './UploadButton';

export interface MediaPickerProps {
  isOpen: boolean;
  kind: 'image' | 'all';
  isMultiple?: boolean;
  onClose: () => void;
  onPick: (files: MediaFile[]) => void;
}

export const MediaPickerDialog = ({ isOpen, kind, isMultiple = false, onClose, onPick }: MediaPickerProps) => {
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [picked, setPicked] = useState<MediaFile[]>([]);
  const media = useMedia(kind, search, page, isOpen);

  useEffect(() => {
    if (isOpen) {
      setPicked([]);
      setSearch('');
      setPage(1);
    }
  }, [isOpen]);

  const choose = (file: MediaFile) =>
    setPicked((current) => {
      if (current.some((item) => item.id === file.id)) {
        return current.filter((item) => item.id !== file.id);
      }
      return isMultiple ? [...current, file] : [file];
    });

  return (
    <Dialog open={isOpen} onClose={onClose} maxWidth="md" fullWidth>
      <DialogTitle>{kind === 'image' ? (isMultiple ? 'Choose photos' : 'Choose an image') : 'Choose a file'}</DialogTitle>
      <DialogContent>
        <Stack spacing={2}>
          <PageTop>
            <Grow>
              <SearchInput
                label="Search files"
                value={search}
                onSearch={(text) => {
                  setSearch(text);
                  setPage(1);
                }}
              />
            </Grow>
            <UploadButton kind={kind} isMultiple={isMultiple} onUploaded={(files) => setPicked((current) => (isMultiple ? [...current, ...files] : files.slice(0, 1)))} />
          </PageTop>
          {media.isError ? (
            <Problem error={media.error} />
          ) : media.isPending ? (
            <Loading />
          ) : media.data.files.length === 0 ? (
            <Empty title="No files found" text="Upload a file, or try another search." />
          ) : (
            <MediaGrid files={media.data.files} pickedIds={picked.map((file) => file.id)} onChoose={choose} />
          )}
          {media.data && media.data.pages > 1 && (
            <PageTop>
              <Button disabled={page <= 1} onClick={() => setPage(page - 1)}>
                Previous
              </Button>
              <Button disabled={page >= media.data.pages} onClick={() => setPage(page + 1)}>
                Next
              </Button>
            </PageTop>
          )}
        </Stack>
      </DialogContent>
      <DialogActions>
        <Button onClick={onClose}>Cancel</Button>
        <Button
          variant="contained"
          disabled={picked.length === 0}
          onClick={() => {
            onPick(picked);
            onClose();
          }}
        >
          {picked.length > 1 ? `Use ${picked.length} files` : 'Use this file'}
        </Button>
      </DialogActions>
    </Dialog>
  );
};
