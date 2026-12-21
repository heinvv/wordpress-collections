import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { useState } from 'react';
import { MediaGrid } from '../components/MediaGrid';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { SearchInput } from '../components/SearchInput';
import { UploadButton } from '../components/UploadButton';
import { useMedia } from '../queries';
import type { MediaFile } from '../types';
import { MediaDetails } from './MediaDetails';

export const MediaPage = () => {
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [opened, setOpened] = useState<MediaFile | null>(null);
  const media = useMedia('all', search, page);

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
        <MediaGrid files={media.data.files} onChoose={setOpened} />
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
      {opened && <MediaDetails key={opened.id} file={opened} onClose={() => setOpened(null)} />}
    </PageBody>
  );
};
