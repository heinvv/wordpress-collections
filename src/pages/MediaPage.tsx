import Button from '@mui/material/Button';
import MenuItem from '@mui/material/MenuItem';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { DropZone } from '../components/DropZone';
import { MediaFilterBar } from '../components/MediaFilterBar';
import { MediaGrid } from '../components/MediaGrid';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop } from '../components/Page.styles';
import { SearchInput } from '../components/SearchInput';
import { UploadButton } from '../components/UploadButton';
import { useMedia, useMoveToFolder, useRemoveMediaFiles, type MediaFilters } from '../queries';
import type { MediaFile } from '../types';
import { MediaDetails } from './MediaDetails';
import { SelectionBar } from './MediaPage.styles';

export const MediaPage = () => {
  const [filters, setFilters] = useState<MediaFilters>({ kind: 'all', search: '' });
  const [page, setPage] = useState(1);
  const [opened, setOpened] = useState<MediaFile | null>(null);
  const media = useMedia(filters, page);
  const [selectedForRemoval, setSelectedForRemoval] = useState<number[] | null>(null);
  const [isRemoving, setIsRemoving] = useState(false);
  const removeFiles = useRemoveMediaFiles();
  const moveToFolder = useMoveToFolder();
  const folders = media.data?.folders ?? [];
  const { tell, tellProblem } = useMessages();
  const toggle = (file: MediaFile) => setSelectedForRemoval((current) => (current?.includes(file.id) ? current.filter((id) => id !== file.id) : [...(current ?? []), file.id]));
  const remove = () => {
    setIsRemoving(false);
    removeFiles.mutate(selectedForRemoval ?? [], {
      onSuccess: ({ removed, kept }) => {
        setSelectedForRemoval(kept.length > 0 ? kept.map((file) => file.id) : null);
        const done = sprintf(/* translators: %d: a number of files */ _n('%d file removed.', '%d files removed.', removed.length, 'collections-dashboard'), removed.length);
        if (kept.length === 0) {
          tell(done);
          return;
        }
        tellProblem(
          sprintf(
            /* translators: 1: how many files were removed, such as "2 files removed.", 2: the files that were kept, with why */
            __('%1$s Kept, and still selected: %2$s', 'collections-dashboard'),
            done,
            kept.map((file) => `${file.fileName} (${file.reason})`).join('; '),
          ),
        );
      },
      onError: tellProblem,
    });
  };
  const filter = (next: MediaFilters) => {
    setFilters(next);
    setPage(1);
  };
  const isFiltered = filters.search !== '' || filters.kind !== 'all' || Boolean(filters.month || filters.unattached || filters.mine || filters.folder);
  const move = (folder: number) =>
    moveToFolder.mutate(
      { ids: selectedForRemoval ?? [], folder },
      {
        onSuccess: ({ moved }) => {
          const name = folders.find((each) => each.id === folder)?.name;
          tell(
            name
              ? sprintf(/* translators: 1: a number of files, 2: a folder */ _n('%1$d file moved to %2$s', '%1$d files moved to %2$s', moved.length, 'collections-dashboard'), moved.length, name)
              : sprintf(/* translators: %d: a number of files */ _n('%d file taken out of its folder', '%d files taken out of their folders', moved.length, 'collections-dashboard'), moved.length),
          );
          setSelectedForRemoval(null);
        },
        onError: tellProblem,
      },
    );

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
        {selectedForRemoval === null && media.data && media.data.files.length > 0 && <Button onClick={() => setSelectedForRemoval([])}>{__('Select', 'collections-dashboard')}</Button>}
        <UploadButton kind="all" isMultiple folder={filters.folder} />
      </PageTop>
      {selectedForRemoval !== null && (
        <SelectionBar>
          <span>{sprintf(/* translators: %d: a number of files */ _n('%d file selected', '%d files selected', selectedForRemoval.length, 'collections-dashboard'), selectedForRemoval.length)}</span>
          {folders.length > 0 && (
            <TextField select size="small" label={__('Move to folder', 'collections-dashboard')} value="" disabled={selectedForRemoval.length === 0 || moveToFolder.isPending} onChange={(event) => move(Number(event.target.value))} sx={{ minWidth: 180 }}>
              <MenuItem value={0}>{__('No folder', 'collections-dashboard')}</MenuItem>
              {folders.map((folder) => (
                <MenuItem key={folder.id} value={folder.id} sx={{ pl: 2 + folder.depth * 2 }}>
                  {folder.name}
                </MenuItem>
              ))}
            </TextField>
          )}
          <Button color="error" disabled={selectedForRemoval.length === 0} loading={removeFiles.isPending} onClick={() => setIsRemoving(true)}>
            {__('Remove', 'collections-dashboard')}
          </Button>
          <Button variant="text" onClick={() => setSelectedForRemoval(null)}>
            {__('Done', 'collections-dashboard')}
          </Button>
        </SelectionBar>
      )}
      <MediaFilterBar filters={filters} months={media.data?.months ?? []} folders={folders} onChange={filter} />
      <DropZone kind="all" folder={filters.folder}>
        {media.isError ? (
          <Problem error={media.error} onRetry={() => void media.refetch()} />
        ) : media.isPending ? (
          <Loading />
        ) : media.data.files.length === 0 ? (
          <Empty title={isFiltered ? __('Nothing found', 'collections-dashboard') : __('No files yet', 'collections-dashboard')} />
        ) : (
          <MediaGrid files={media.data.files} onChoose={selectedForRemoval === null ? setOpened : toggle} pickedIds={selectedForRemoval ?? undefined} isUnordered />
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
      <ConfirmDialog
        isOpen={isRemoving}
        title={sprintf(/* translators: %d: a number of files */ _n('Remove %d file?', 'Remove %d files?', selectedForRemoval?.length ?? 0, 'collections-dashboard'), selectedForRemoval?.length ?? 0)}
        text={__('They are removed for good, with all their sizes. Files that are still used on the website are kept.', 'collections-dashboard')}
        confirmLabel={__('Remove files', 'collections-dashboard')}
        isRisky
        onConfirm={remove}
        onCancel={() => setIsRemoving(false)}
      />
      {opened && <MediaDetails key={opened.id} file={opened} onClose={() => setOpened(null)} />}
    </PageBody>
  );
};
