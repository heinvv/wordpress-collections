import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { useMedia } from '../queries';
import type { MediaFile, MediaLimits } from '../types';
import { DropZone } from './DropZone';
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
  const media = useMedia({ kind, search }, page, isOpen);

  useEffect(() => {
    if (isOpen) {
      setPicked([]);
      setSearch('');
      setPage(1);
    }
  }, [isOpen]);

  /** Uploaded files are picked, when they fit the field. */
  const pickUploaded = (files: MediaFile[]) => {
    const fitting = files.filter((file) => reasonNotToChoose(file) === null);
    const misfitting = files.find((file) => reasonNotToChoose(file) !== null);
    if (misfitting) {
      tellProblem(
        sprintf(
          /* translators: 1: a file name, 2: why it does not fit, such as a size limit */
          __('%1$s is uploaded, but it does not fit here: %2$s.', 'collections-dashboard'),
          misfitting.fileName,
          reasonNotToChoose(misfitting) ?? '',
        ),
      );
    }
    setPicked((current) => (isMultiple ? [...current, ...fitting] : fitting.slice(0, 1)));
  };

  const choose = (file: MediaFile) =>
    setPicked((current) => {
      if (current.some((item) => item.id === file.id)) {
        return current.filter((item) => item.id !== file.id);
      }
      return isMultiple ? [...current, file] : [file];
    });

  return (
    <Dialog open={isOpen} onClose={onClose} maxWidth="md" fullWidth>
      <DialogTitle>{kind === 'image' ? (isMultiple ? __('Choose photos', 'collections-dashboard') : __('Choose an image', 'collections-dashboard')) : __('Choose a file', 'collections-dashboard')}</DialogTitle>
      <DialogContent>
        <Stack spacing={2}>
          <PageTop>
            <Grow>
              <SearchInput
                label={__('Search files', 'collections-dashboard')}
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
              onUploaded={pickUploaded}
            />
          </PageTop>
          <DropZone kind={kind} isMultiple={isMultiple} onUploaded={pickUploaded}>
            {media.isError ? (
              <Problem error={media.error} />
            ) : media.isPending ? (
              <Loading />
            ) : media.data.files.length === 0 ? (
              <Empty title={__('No files found', 'collections-dashboard')} text={__('Upload a file, or try another search.', 'collections-dashboard')} />
            ) : (
              <MediaGrid files={media.data.files} pickedIds={picked.map((file) => file.id)} onChoose={choose} reasonNotToChoose={reasonNotToChoose} />
            )}
          </DropZone>
          {media.data && media.data.pages > 1 && (
            <PageTop>
              <Button disabled={page <= 1} onClick={() => setPage(page - 1)}>
                {__('Previous', 'collections-dashboard')}
              </Button>
              <Button disabled={page >= media.data.pages} onClick={() => setPage(page + 1)}>
                {__('Next', 'collections-dashboard')}
              </Button>
            </PageTop>
          )}
        </Stack>
      </DialogContent>
      <DialogActions>
        <Button onClick={onClose}>{__('Cancel', 'collections-dashboard')}</Button>
        <Button
          variant="contained"
          disabled={picked.length === 0}
          onClick={() => {
            onPick(picked);
            onClose();
          }}
        >
          {picked.length > 1 ? sprintf(/* translators: %d: the number of files */ _n('Use %d file', 'Use %d files', picked.length, 'collections-dashboard'), picked.length) : __('Use this file', 'collections-dashboard')}
        </Button>
      </DialogActions>
    </Dialog>
  );
};
