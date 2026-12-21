import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import { useEffect, useState } from 'react';
import { useMedia } from '../queries';
import type { MediaFile, MediaLimits } from '../types';
import { MediaGrid } from './MediaGrid';
import { misfit } from './mediaFit';
import { useMessages } from './Messages';
import { Empty, Loading, Problem } from './Notices';
import { Grow, PageTop } from './Page.styles';
import { SearchInput } from './SearchInput';
import { UploadButton } from './UploadButton';

export interface MediaPickerProps {
  isOpen: boolean;
  kind: 'image' | 'all';
  isMultiple?: boolean;
  /** The field's limits: files outside them are shown but cannot be picked. */
  limits?: MediaLimits;
  /** The field's allowed file extensions, comma separated. */
  mimeTypes?: string;
  onClose: () => void;
  onPick: (files: MediaFile[]) => void;
}

export const MediaPickerDialog = ({ isOpen, kind, isMultiple = false, limits, mimeTypes, onClose, onPick }: MediaPickerProps) => {
  const { tellProblem } = useMessages();
  const reasonNotToChoose = (file: MediaFile) => misfit(file, limits, mimeTypes);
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
            <UploadButton
              kind={kind}
              isMultiple={isMultiple}
              onUploaded={(files) => {
                const fitting = files.filter((file) => reasonNotToChoose(file) === null);
                const misfitting = files.find((file) => reasonNotToChoose(file) !== null);
                if (misfitting) {
                  tellProblem(`${misfitting.fileName} is uploaded, but it does not fit here: ${reasonNotToChoose(misfitting)?.toLowerCase()}.`);
                }
                setPicked((current) => (isMultiple ? [...current, ...fitting] : fitting.slice(0, 1)));
              }}
            />
          </PageTop>
          {media.isError ? (
            <Problem error={media.error} />
          ) : media.isPending ? (
            <Loading />
          ) : media.data.files.length === 0 ? (
            <Empty title="No files found" text="Upload a file, or try another search." />
          ) : (
            <MediaGrid files={media.data.files} pickedIds={picked.map((file) => file.id)} onChoose={choose} reasonNotToChoose={reasonNotToChoose} />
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
