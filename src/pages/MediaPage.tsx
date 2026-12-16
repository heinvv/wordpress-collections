import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { useState } from 'react';
import { MediaGrid } from '../components/MediaGrid';
import { useMessages } from '../components/Messages';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { SearchInput } from '../components/SearchInput';
import { UploadButton } from '../components/UploadButton';
import { useDescribeMedia, useMedia } from '../queries';
import type { MediaFile } from '../types';
import { Preview } from './MediaPage.styles';

export const MediaPage = () => {
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [opened, setOpened] = useState<MediaFile | null>(null);
  const [alt, setAlt] = useState('');
  const media = useMedia('all', search, page);
  const describe = useDescribeMedia();
  const { tell, tellProblem } = useMessages();

  return (
    <PageBody>
      <PageTop>
        <Grow>
          <Typography variant="h1">Media</Typography>
        </Grow>
        <SearchInput
          label="Search files"
          value={search}
          onSearch={(text) => {
            setSearch(text);
            setPage(1);
          }}
        />
        <UploadButton kind="all" isMultiple />
      </PageTop>
      {media.isError ? (
        <Problem error={media.error} onRetry={() => void media.refetch()} />
      ) : media.isPending ? (
        <Loading />
      ) : media.data.files.length === 0 ? (
        <Empty title={search ? 'Nothing found' : 'No files yet'} />
      ) : (
        <MediaGrid
          files={media.data.files}
          onChoose={(file) => {
            setOpened(file);
            setAlt(file.alt);
          }}
        />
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
      <Dialog open={opened !== null} onClose={() => setOpened(null)} maxWidth="sm" fullWidth>
        <DialogTitle>{opened?.fileName}</DialogTitle>
        <DialogContent>
          <Stack spacing={2}>
            {opened?.isImage && <Preview src={opened.large ?? opened.url} alt={opened.alt} />}
            <Typography variant="body2" color="textSecondary">
              {[opened?.width ? `${opened.width} × ${opened.height}` : '', opened?.size].filter(Boolean).join(', ')}
            </Typography>
            {opened?.isImage && (
              <TextField
                label="Description for people who cannot see the image"
                value={alt}
                onChange={(event) => setAlt(event.target.value)}
                slotProps={{ inputLabel: { shrink: true } }}
              />
            )}
          </Stack>
        </DialogContent>
        <DialogActions>
          <Button href={opened?.url ?? ''} target="_blank" rel="noreferrer">
            Open file
          </Button>
          {opened?.isImage ? (
            <Button
              variant="contained"
              loading={describe.isPending}
              onClick={() =>
                describe.mutate(
                  { id: opened.id, alt },
                  {
                    onSuccess: () => {
                      tell('Description saved');
                      setOpened(null);
                    },
                    onError: tellProblem,
                  },
                )
              }
            >
              Save description
            </Button>
          ) : (
            <Button onClick={() => setOpened(null)}>Close</Button>
          )}
        </DialogActions>
      </Dialog>
    </PageBody>
  );
};
