import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { MediaFilterBar } from '../components/MediaFilterBar';
import { MediaGrid } from '../components/MediaGrid';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { SearchInput } from '../components/SearchInput';
import { UploadButton } from '../components/UploadButton';
import { useMedia, type MediaFilters } from '../queries';
import type { MediaFile } from '../types';
import { MediaDetails } from './MediaDetails';

export const MediaPage = () => {
  const [filters, setFilters] = useState<MediaFilters>({ kind: 'all', search: '' });
  const [page, setPage] = useState(1);
  const [opened, setOpened] = useState<MediaFile | null>(null);
  const media = useMedia(filters, page);
  const filter = (next: MediaFilters) => {
    setFilters(next);
    setPage(1);
  };
  const isFiltered = filters.search !== '' || filters.kind !== 'all' || Boolean(filters.month || filters.unattached || filters.mine);

  return (
    <PageBody>
      <PageTop>
        <Grow>
          <Typography variant="h1">{__('Media', 'collections-dashboard')}</Typography>
        </Grow>
        <SearchInput
          label={__('Search files', 'collections-dashboard')}
          value={filters.search}
          onSearch={(search) => filter({ ...filters, search })}
        />
        <UploadButton kind="all" isMultiple />
      </PageTop>
      <MediaFilterBar filters={filters} months={media.data?.months ?? []} onChange={filter} />
      {media.isError ? (
        <Problem error={media.error} onRetry={() => void media.refetch()} />
      ) : media.isPending ? (
        <Loading />
      ) : media.data.files.length === 0 ? (
        <Empty title={isFiltered ? __('Nothing found', 'collections-dashboard') : __('No files yet', 'collections-dashboard')} />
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
