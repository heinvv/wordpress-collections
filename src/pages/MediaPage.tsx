import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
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
          <Typography variant="h1">{__('Media', 'collections-dashboard')}</Typography>
        </Grow>
        <SearchInput
          label={__('Search files', 'collections-dashboard')}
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
        <Empty title={search ? __('Nothing found', 'collections-dashboard') : __('No files yet', 'collections-dashboard')} />
      ) : (
        <MediaGrid files={media.data.files} onChoose={setOpened} />
      )}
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
      {opened && <MediaDetails key={opened.id} file={opened} onClose={() => setOpened(null)} />}
    </PageBody>
  );
};
