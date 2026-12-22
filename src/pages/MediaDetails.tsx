import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { type ChangeEvent, useRef, useState } from 'react';
import { Link } from 'react-router';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { Grow } from '../components/Page.styles';
import { useMessages } from '../components/Messages';
import { formatMoment } from '../format';
import { useStartData } from '../layout/useStartData';
import { useDeleteMedia, useDescribeMedia, useMediaUsage, useReplaceMedia } from '../queries';
import type { MediaFile, MediaUse } from '../types';
import { Preview } from './MediaPage.styles';

const pathOf = (use: Pick<MediaUse, 'kind' | 'id' | 'collection'>): string | null =>
  use.kind === 'entry' && use.collection ? `/content/${use.collection}/${use.id}` : null;

const UseLink = ({ use }: { use: Pick<MediaUse, 'kind' | 'id' | 'collection' | 'title'> }) => {
  const path = pathOf(use);
  return path ? <Link to={path}>{use.title}</Link> : <>{use.title}</>;
};

interface MediaDetailsProps {
  file: MediaFile;
  onClose: () => void;
}

/** One file: its preview and details, which can be changed, and replacing or removing it. */
export const MediaDetails = ({ file, onClose }: MediaDetailsProps) => {
  const [details, setDetails] = useState({ title: file.title, alt: file.alt, caption: file.caption ?? '', description: file.description ?? '' });
  const [isRemoving, setIsRemoving] = useState(false);
  const replaceInput = useRef<HTMLInputElement>(null);
  const describe = useDescribeMedia();
  const remove = useDeleteMedia();
  const replace = useReplaceMedia();
  const usage = useMediaUsage(file.id);
  const { tell, tellProblem } = useMessages();
  const { canUpload } = useStartData();
  const usedIn = usage.data?.usedIn ?? [];
  const facts = [file.width ? sprintf(/* translators: 1: width in pixels, 2: height in pixels */ __('%1$d × %2$d', 'collections-dashboard'), file.width, file.height) : '', file.size, file.date ? sprintf(/* translators: %s: when the file was uploaded */ __('uploaded %s', 'collections-dashboard'), formatMoment(file.date)) : ''].filter(Boolean).join(', ');
  const field = (key: keyof typeof details) => ({
    value: details[key],
    onChange: (event: ChangeEvent<HTMLInputElement>) => setDetails((current) => ({ ...current, [key]: event.target.value })),
    slotProps: { inputLabel: { shrink: true } },
  });

  const save = () =>
    describe.mutate(
      { id: file.id, ...details },
      {
        onSuccess: () => {
          tell(__('Details saved', 'collections-dashboard'));
          onClose();
        },
        onError: tellProblem,
      },
    );

  const removeFile = () =>
    remove.mutate(file.id, {
      onSuccess: () => {
        tell(__('File removed', 'collections-dashboard'));
        onClose();
      },
      onError: (problem) => {
        setIsRemoving(false);
        tellProblem(problem);
      },
    });

  return (
    <>
      <Dialog open onClose={onClose} maxWidth="sm" fullWidth>
        <DialogTitle>{file.fileName}</DialogTitle>
        <DialogContent>
          <Stack spacing={2}>
            {file.isImage && <Preview src={file.large ?? file.url} alt={file.alt} />}
            <Stack spacing={0.5}>
              <Typography variant="body2" color="textSecondary">
                {facts}
              </Typography>
              {file.uploadedTo && (
                <Typography variant="body2" color="textSecondary">
                  {__('Uploaded to', 'collections-dashboard')} <UseLink use={{ kind: 'entry', ...file.uploadedTo }} />
                </Typography>
              )}
              {usedIn.length > 0 && (
                <Typography variant="body2" color="textSecondary">
                  {__('Used in', 'collections-dashboard')}{' '}
                  {usedIn.map((use, index) => (
                    <span key={`${use.kind}-${use.id}`}>
                      {index > 0 && ', '}
                      <UseLink use={use} />
                    </span>
                  ))}
                </Typography>
              )}
            </Stack>
            <TextField label={__('Title', 'collections-dashboard')} {...field('title')} />
            {file.isImage && <TextField label={__('Description for people who cannot see the image', 'collections-dashboard')} helperText={__('Alt text', 'collections-dashboard')} {...field('alt')} />}
            <TextField label={__('Caption', 'collections-dashboard')} helperText={__('Shown under the image where the website shows captions', 'collections-dashboard')} multiline minRows={2} {...field('caption')} />
            <TextField label={__('Description', 'collections-dashboard')} multiline minRows={2} {...field('description')} />
          </Stack>
        </DialogContent>
        <DialogActions>
          <Button color="error" disabled={usage.isPending || remove.isPending} onClick={() => setIsRemoving(true)}>
            {__('Remove', 'collections-dashboard')}
          </Button>
          <input
            ref={replaceInput}
            type="file"
            hidden
            accept={file.isImage ? 'image/*' : undefined}
            onChange={(event) => {
              const [replacement] = [...(event.target.files ?? [])];
              event.target.value = '';
              if (replacement) {
                replace.mutate(
                  { id: file.id, file: replacement },
                  {
                    onSuccess: () => {
                      tell(__('File replaced. Everywhere it is used now shows the new file.', 'collections-dashboard'));
                      onClose();
                    },
                    onError: tellProblem,
                  },
                );
              }
            }}
          />
          {canUpload !== false && (
            <Button loading={replace.isPending} onClick={() => replaceInput.current?.click()}>
              {__('Replace file', 'collections-dashboard')}
            </Button>
          )}
          <Grow />
          <Button href={file.url} target="_blank" rel="noreferrer">
            {__('Open file', 'collections-dashboard')}
          </Button>
          <Button variant="contained" loading={describe.isPending} onClick={save}>
            {__('Save', 'collections-dashboard')}
          </Button>
        </DialogActions>
      </Dialog>
      <ConfirmDialog
        isOpen={isRemoving && usedIn.length > 0}
        title={__('This file is still used', 'collections-dashboard')}
        text={sprintf(
          /* translators: %s: list of the entries that use the file */
          __('It is used in %s. Remove it from there first, or put a new file in its place: everywhere it is used then shows the new file.', 'collections-dashboard'),
          usedIn.map((use) => use.title).join(', '),
        )}
        confirmLabel={canUpload === false ? __('Close', 'collections-dashboard') : __('Replace file instead', 'collections-dashboard')}
        cancelLabel={canUpload === false ? __('Cancel', 'collections-dashboard') : __('Close', 'collections-dashboard')}
        onConfirm={() => {
          setIsRemoving(false);
          if (canUpload !== false) {
            replaceInput.current?.click();
          }
        }}
        onCancel={() => setIsRemoving(false)}
      />
      <ConfirmDialog
        isOpen={isRemoving && usedIn.length === 0}
        title={sprintf(/* translators: %s: file name */ __('Remove %s?', 'collections-dashboard'), file.fileName)}
        text={__('Nothing on the website uses it. It is removed for good, with all its sizes.', 'collections-dashboard')}
        confirmLabel={__('Remove file', 'collections-dashboard')}
        isRisky
        onConfirm={removeFile}
        onCancel={() => setIsRemoving(false)}
      />
    </>
  );
};
