import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { makeFile, makeStart, renderPage } from '../test/pagesFixtures';
import type { MediaFile, MediaFolder } from '../types';
import { MediaPage } from './MediaPage';

const choir = makeFile();
const poster = makeFile({ id: 8, fileName: 'poster.pdf', title: 'Poster', isImage: false, mime: 'application/pdf', thumbnail: null, alt: '' });
const folders: MediaFolder[] = [
  { id: 3, name: 'Concerts', parent: 0, depth: 0 },
  { id: 4, name: 'Spring', parent: 3, depth: 1 },
];

const library = (files: MediaFile[], extra: { pages?: number; folders?: MediaFolder[]; months?: string[] } = {}) => ({ files, total: files.length, pages: 1, months: [], folders: [], ...extra });
const mediaRoute = (query = 'kind=all&search=&page=1') => `GET /media?${query}`;

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
});

const renderMedia = (start = makeStart()) => renderPage('/media', <MediaPage />, { start });
const tile = (fileName: string) => screen.getByRole('button', { name: new RegExp(fileName) });

describe('MediaPage', () => {
  it('shows the files', async () => {
    api.answer(mediaRoute(), 200, library([choir, poster]));
    renderMedia();
    expect(await screen.findByRole('img', { name: 'The choir on stage' })).toBeInTheDocument();
    expect(tile('poster.pdf')).toBeInTheDocument();
  });

  it('says there are no files yet', async () => {
    api.answer(mediaRoute(), 200, library([]));
    renderMedia();
    expect(await screen.findByText('No files yet')).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'Select' })).not.toBeInTheDocument();
  });

  it('shows a problem and tries again', async () => {
    api.answer(mediaRoute(), 500, { message: 'Library unavailable.' });
    const { user } = renderMedia();
    expect(await screen.findByText('Library unavailable.')).toBeInTheDocument();
    api.answer(mediaRoute(), 200, library([choir]));
    await user.click(screen.getByRole('button', { name: 'Try again' }));
    expect(await screen.findByRole('img', { name: 'The choir on stage' })).toBeInTheDocument();
  });

  it('searches the files and says when nothing is found', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    api.answer(mediaRoute('kind=all&search=xyz&page=1'), 200, library([]));
    const { user } = renderMedia();
    await user.type(await screen.findByRole('searchbox', { name: 'Search files' }), 'xyz');
    expect(await screen.findByText('Nothing found')).toBeInTheDocument();
  });

  it('filters to files uploaded by the person', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    api.answer(mediaRoute('kind=all&search=&page=1&mine=1'), 200, library([]));
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: 'Uploaded by me' }));
    expect(await screen.findByText('Nothing found')).toBeInTheDocument();
  });

  it('pages through a large library', async () => {
    api.answer(mediaRoute(), 200, library([choir], { pages: 2 }));
    api.answer(mediaRoute('kind=all&search=&page=2'), 200, library([poster], { pages: 2 }));
    const { user } = renderMedia();
    await screen.findByRole('img', { name: 'The choir on stage' });
    expect(screen.getByRole('button', { name: 'Previous' })).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Next' }));
    expect(await screen.findByRole('button', { name: /poster\.pdf/ })).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Previous' }));
    expect(await screen.findByRole('img', { name: 'The choir on stage' })).toBeInTheDocument();
  });

  it('opens the details of a file, and closes them', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    api.answer('GET /media/7/usage', 200, { usedIn: [] });
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: /choir\.jpg/ }));
    expect(screen.getByRole('dialog', { name: 'choir.jpg' })).toBeInTheDocument();
    await user.keyboard('{Escape}');
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'choir.jpg' })).not.toBeInTheDocument());
  });

  it('removes the chosen files after asking', async () => {
    api.answer(mediaRoute(), 200, library([choir, poster]));
    api.answer('POST /media/remove', 200, { removed: [7, 8], kept: [] });
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: 'Select' }));
    expect(screen.getByText('0 files selected')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Remove' })).toBeDisabled();
    await user.click(tile('choir.jpg'));
    await user.click(tile('poster.pdf'));
    expect(tile('choir.jpg')).toHaveAttribute('aria-pressed', 'true');
    expect(screen.getByText('2 files selected')).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Remove' }));
    await user.click(within(screen.getByRole('dialog', { name: 'Remove 2 files?' })).getByRole('button', { name: 'Remove files' }));
    expect(await screen.findByText('2 files removed.')).toBeInTheDocument();
    expect(api.sent('POST /media/remove')).toEqual([{ ids: [7, 8] }]);
    expect(screen.queryByText(/files? selected/)).not.toBeInTheDocument();
  });

  it('keeps the files that are still used selected, and says why', async () => {
    api.answer(mediaRoute(), 200, library([choir, poster]));
    api.answer('POST /media/remove', 200, { removed: [8], kept: [{ id: 7, fileName: 'choir.jpg', reason: 'used in Concert' }] });
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: 'Select' }));
    await user.click(tile('choir.jpg'));
    await user.click(tile('poster.pdf'));
    await user.click(tile('poster.pdf'));
    await user.click(tile('poster.pdf'));
    await user.click(screen.getByRole('button', { name: 'Remove' }));
    await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Remove files' }));
    expect(await screen.findByText('1 file removed. Kept, and still selected: choir.jpg (used in Concert)')).toBeInTheDocument();
    expect(screen.getByText('1 file selected')).toBeInTheDocument();
  });

  it('tells when removing fails', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    api.answer('POST /media/remove', 500, { message: 'Could not remove.' });
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: 'Select' }));
    await user.click(tile('choir.jpg'));
    await user.click(screen.getByRole('button', { name: 'Remove' }));
    await user.click(within(screen.getByRole('dialog', { name: 'Remove 1 file?' })).getByRole('button', { name: 'Remove files' }));
    expect(await screen.findByText('Could not remove.')).toBeInTheDocument();
  });

  it('stops choosing with Done, and asks nothing when removing is cancelled', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    const { user } = renderMedia();
    await user.click(await screen.findByRole('button', { name: 'Select' }));
    await user.click(tile('choir.jpg'));
    await user.click(screen.getByRole('button', { name: 'Remove' }));
    await user.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    await user.click(screen.getByRole('button', { name: 'Done' }));
    expect(screen.queryByText('1 file selected')).not.toBeInTheDocument();
    expect(api.routes()).not.toContain('POST /media/remove');
  });

  describe('with a media folder plugin', () => {
    const chooseFolder = async (user: ReturnType<typeof renderMedia>['user'], name: string) => {
      await user.click(screen.getByRole('combobox', { name: 'Move to folder' }));
      await user.click(await screen.findByRole('option', { name }));
    };

    it('moves the chosen files to a folder', async () => {
      api.answer(mediaRoute(), 200, library([choir, poster], { folders }));
      api.answer('POST /media/folder', 200, { moved: [7] });
      const { user } = renderMedia();
      await user.click(await screen.findByRole('button', { name: 'Select' }));
      expect(screen.getByRole('combobox', { name: 'Move to folder' })).toHaveAttribute('aria-disabled', 'true');
      await user.click(tile('choir.jpg'));
      await chooseFolder(user, 'Spring');
      expect(await screen.findByText('1 file moved to Spring')).toBeInTheDocument();
      expect(api.sent('POST /media/folder')).toEqual([{ ids: [7], folder: 4 }]);
      expect(screen.queryByText(/selected/)).not.toBeInTheDocument();
    });

    it('takes files out of their folders', async () => {
      api.answer(mediaRoute(), 200, library([choir, poster], { folders }));
      api.answer('POST /media/folder', 200, { moved: [7, 8] });
      const { user } = renderMedia();
      await user.click(await screen.findByRole('button', { name: 'Select' }));
      await user.click(tile('choir.jpg'));
      await user.click(tile('poster.pdf'));
      await chooseFolder(user, 'No folder');
      expect(await screen.findByText('2 files taken out of their folders')).toBeInTheDocument();
    });

    it('tells when moving fails', async () => {
      api.answer(mediaRoute(), 200, library([choir], { folders }));
      api.answer('POST /media/folder', 500, { message: 'Folder is gone.' });
      const { user } = renderMedia();
      await user.click(await screen.findByRole('button', { name: 'Select' }));
      await user.click(tile('choir.jpg'));
      await chooseFolder(user, 'Concerts');
      expect(await screen.findByText('Folder is gone.')).toBeInTheDocument();
    });

    it('shows the files of one folder and uploads into it', async () => {
      api.answer(mediaRoute(), 200, library([choir], { folders }));
      api.answer(mediaRoute('kind=all&search=&page=1&folder=3'), 200, library([poster], { folders }));
      api.answer('POST /media', 200, poster);
      const { user } = renderMedia();
      await screen.findByRole('img', { name: 'The choir on stage' });
      await user.click(screen.getByRole('combobox', { name: 'Folder' }));
      await user.click(await screen.findByRole('option', { name: 'Concerts' }));
      expect(await screen.findByRole('button', { name: /poster\.pdf/ })).toBeInTheDocument();

      await user.upload(document.querySelector<HTMLInputElement>('input[type=file]') as HTMLInputElement, new File(['%PDF'], 'flyer.pdf', { type: 'application/pdf' }));
      expect(await screen.findByText('File uploaded')).toBeInTheDocument();
      expect((api.sent('POST /media')[0] as FormData).get('folder')).toBe('3');
    });
  });

  it('uploads files dropped on the library', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    api.answer('POST /media', 200, poster);
    renderMedia();
    const grid = (await screen.findByRole('img', { name: 'The choir on stage' })).closest('ul') as HTMLElement;
    const files = [new File(['a'], 'a.jpg', { type: 'image/jpeg' }), new File(['b'], 'b.jpg', { type: 'image/jpeg' })];
    const dataTransfer = { types: ['Files'], files, dropEffect: 'none' };
    fireEvent.dragEnter(grid, { dataTransfer });
    expect(screen.getByText('Drop files to upload')).toBeInTheDocument();
    fireEvent.drop(grid, { dataTransfer });
    expect(await screen.findByText('2 files uploaded')).toBeInTheDocument();
    await waitFor(() => expect(screen.queryByText('Drop files to upload')).not.toBeInTheDocument());
  });

  it('offers no upload to someone who may not upload', async () => {
    api.answer(mediaRoute(), 200, library([choir]));
    renderMedia(makeStart({ canUpload: false }));
    await screen.findByRole('img', { name: 'The choir on stage' });
    expect(screen.queryByRole('button', { name: 'Upload' })).not.toBeInTheDocument();
  });
});
