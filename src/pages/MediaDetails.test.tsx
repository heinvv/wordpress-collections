import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { makeFile, makeStart, renderPage } from '../test/pagesFixtures';
import type { MediaFile, MediaUse } from '../types';
import { MediaDetails } from './MediaDetails';

let api: FakeApi;
beforeEach(() => {
  api = fakeApi();
});

const usedIn = (uses: MediaUse[]) => api.answer('GET /media/7/usage', 200, { usedIn: uses });

const renderDetails = (file: MediaFile = makeFile(), start = makeStart()) => {
  const onClose = vi.fn();
  return { onClose, ...renderPage('/media', <MediaDetails file={file} onClose={onClose} />, { start }) };
};

const dialog = () => screen.getByRole('dialog', { name: 'choir.jpg' });
const removeButton = () => within(dialog()).getByRole('button', { name: 'Remove' });

describe('MediaDetails', () => {
  it('shows the image with what is known about it', async () => {
    usedIn([]);
    renderDetails(makeFile({ date: new Date().toISOString(), uploadedBy: 'Nora' }));
    expect(within(dialog()).getByRole('img', { name: 'The choir on stage' })).toHaveAttribute('src', 'https://example.test/choir-1024.jpg');
    expect(screen.getByText('1200 × 800, 240 KB, uploaded Just now, by Nora')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Open file' })).toHaveAttribute('href', 'https://example.test/choir.jpg');
    await waitFor(() => expect(removeButton()).toBeEnabled());
  });

  it('plays a video and an audio file, and shows a PDF', () => {
    usedIn([]);
    const { unmount } = renderDetails(makeFile({ isImage: false, mime: 'video/mp4', fileName: 'choir.jpg', width: 0 }));
    expect(document.querySelector('video')).toHaveAttribute('src', 'https://example.test/choir.jpg');
    expect(screen.queryByRole('button', { name: 'Edit image' })).not.toBeInTheDocument();
    expect(screen.queryByLabelText('Description for people who cannot see the image')).not.toBeInTheDocument();
    unmount();

    renderDetails(makeFile({ isImage: false, mime: 'audio/mpeg', width: 0 })).unmount();
    renderDetails(makeFile({ isImage: false, mime: 'application/pdf', fileName: 'choir.jpg', width: 0 }));
    expect(screen.getByTitle('choir.jpg')).toHaveAttribute('src', 'https://example.test/choir.jpg');
  });

  it('shows nothing to preview for other files', () => {
    usedIn([]);
    renderDetails(makeFile({ isImage: false, mime: 'application/zip', width: 0 }));
    expect(within(dialog()).queryByRole('img')).not.toBeInTheDocument();
    expect(document.querySelector('video, audio, iframe')).toBeNull();
  });

  it('links to the entry it was uploaded to and the entries that use it', async () => {
    usedIn([
      { kind: 'entry', id: 5, title: 'Concert', collection: 'event' },
      { kind: 'single', id: 'footer', title: 'Footer', collection: null, waiting: true },
    ]);
    renderDetails(makeFile({ uploadedTo: { id: 6, title: 'Festival', collection: 'event' } }));
    expect(screen.getByRole('link', { name: 'Festival' })).toHaveAttribute('href', '/content/event/6');
    expect(await screen.findByRole('link', { name: 'Concert' })).toHaveAttribute('href', '/content/event/5');
    expect(screen.getByText(/Footer \(in a change waiting to be published\)/)).toBeInTheDocument();
    expect(screen.queryByRole('link', { name: 'Footer' })).not.toBeInTheDocument();
  });

  it('saves changed details and closes', async () => {
    usedIn([]);
    api.answer('PUT /media/7', 200, makeFile());
    const { user, onClose } = renderDetails();
    await user.clear(screen.getByLabelText('Title'));
    await user.type(screen.getByLabelText('Title'), 'Spring choir');
    await user.type(screen.getByLabelText('Caption'), 'In the church');
    await user.click(screen.getByRole('button', { name: 'Save' }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
    expect(api.sent('PUT /media/7')).toEqual([{ title: 'Spring choir', alt: 'The choir on stage', caption: 'In the church', description: '' }]);
    expect(await screen.findByText('Details saved')).toBeInTheDocument();
  });

  it('stays open when saving fails', async () => {
    usedIn([]);
    api.answer('PUT /media/7', 403, { message: 'You may not change this file.' });
    const { user, onClose } = renderDetails();
    await user.click(screen.getByRole('button', { name: 'Save' }));
    expect(await screen.findByText('You may not change this file.')).toBeInTheDocument();
    expect(onClose).not.toHaveBeenCalled();
  });

  it('copies the address of the file', async () => {
    usedIn([]);
    const { user } = renderDetails();
    const writeText = vi.spyOn(navigator.clipboard, 'writeText').mockResolvedValue();
    await user.click(screen.getByRole('button', { name: 'Copy address' }));
    expect(writeText).toHaveBeenCalledWith('https://example.test/choir.jpg');
    expect(await screen.findByText('Address copied')).toBeInTheDocument();
  });

  it('says how to copy the address when the browser does not allow it', async () => {
    usedIn([]);
    const { user } = renderDetails();
    vi.spyOn(navigator.clipboard, 'writeText').mockRejectedValue(new Error('Denied'));
    await user.click(screen.getByRole('button', { name: 'Copy address' }));
    expect(await screen.findByText('The address could not be copied. Open the file and copy it from the address bar.')).toBeInTheDocument();
  });

  it('removes a file nothing uses, after asking', async () => {
    usedIn([]);
    api.answer('DELETE /media/7', 200, { done: true });
    const { user, onClose } = renderDetails();
    await waitFor(() => expect(removeButton()).toBeEnabled());
    await user.click(removeButton());
    const confirm = screen.getByRole('dialog', { name: 'Remove choir.jpg?' });
    await user.click(within(confirm).getByRole('button', { name: 'Remove file' }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
    expect(await screen.findByText('File removed')).toBeInTheDocument();
  });

  it('tells when removing fails and stops asking', async () => {
    usedIn([]);
    api.answer('DELETE /media/7', 500, { message: 'Could not remove.' });
    const { user, onClose } = renderDetails();
    await waitFor(() => expect(removeButton()).toBeEnabled());
    await user.click(removeButton());
    await user.click(within(screen.getByRole('dialog', { name: 'Remove choir.jpg?' })).getByRole('button', { name: 'Remove file' }));
    expect(await screen.findByText('Could not remove.')).toBeInTheDocument();
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Remove choir.jpg?' })).not.toBeInTheDocument());
    expect(onClose).not.toHaveBeenCalled();
  });

  it('offers to replace a file that is still used instead of removing it', async () => {
    usedIn([{ kind: 'entry', id: 5, title: 'Concert', collection: 'event' }]);
    const { user } = renderDetails();
    await screen.findByRole('link', { name: 'Concert' });
    await user.click(removeButton());
    const warning = screen.getByRole('dialog', { name: 'This file is still used' });
    expect(warning).toHaveTextContent('It is used in Concert.');
    const fileInput = document.querySelector<HTMLInputElement>('input[type=file]');
    const choose = vi.spyOn(fileInput as HTMLInputElement, 'click');
    await user.click(within(warning).getByRole('button', { name: 'Replace file instead' }));
    expect(choose).toHaveBeenCalled();
    expect(api.routes()).not.toContain('DELETE /media/7');
  });

  it('only explains why a used file stays to someone who may not upload', async () => {
    usedIn([{ kind: 'entry', id: 5, title: 'Concert', collection: 'event' }]);
    const { user } = renderDetails(makeFile(), makeStart({ canUpload: false }));
    await screen.findByRole('link', { name: 'Concert' });
    expect(screen.queryByRole('button', { name: 'Replace file' })).not.toBeInTheDocument();
    await user.click(removeButton());
    const warning = screen.getByRole('dialog', { name: 'This file is still used' });
    await user.click(within(warning).getByRole('button', { name: 'Close' }));
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'This file is still used' })).not.toBeInTheDocument());
  });

  it('replaces the file with another one', async () => {
    usedIn([]);
    api.answer('POST /media/7/file', 200, makeFile());
    const { user, onClose } = renderDetails();
    const replacement = new File(['new'], 'choir-new.jpg', { type: 'image/jpeg' });
    await user.upload(document.querySelector<HTMLInputElement>('input[type=file]') as HTMLInputElement, replacement);
    await waitFor(() => expect(onClose).toHaveBeenCalled());
    expect((api.sent('POST /media/7/file')[0] as FormData).get('file')).toBeInstanceOf(File);
    expect(await screen.findByText('File replaced. Everywhere it is used now shows the new file.')).toBeInTheDocument();
  });

  it('tells when replacing fails', async () => {
    usedIn([]);
    api.answer('POST /media/7/file', 413, { message: 'Too large.' });
    const { user, onClose } = renderDetails();
    await user.upload(document.querySelector<HTMLInputElement>('input[type=file]') as HTMLInputElement, new File(['new'], 'big.jpg', { type: 'image/jpeg' }));
    expect(await screen.findByText('Too large.')).toBeInTheDocument();
    expect(onClose).not.toHaveBeenCalled();
  });

  it('brings back the original of an edited image', async () => {
    usedIn([]);
    api.answer('POST /media/7/restore', 200, makeFile());
    const { user, onClose } = renderDetails(makeFile({ hasOriginal: true }));
    await user.click(screen.getByRole('button', { name: 'Restore original' }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
    expect(await screen.findByText('The original image is back.')).toBeInTheDocument();
  });

  it('tells when the original cannot be brought back', async () => {
    usedIn([]);
    api.answer('POST /media/7/restore', 404, { message: 'The original is gone.' });
    const { user } = renderDetails(makeFile({ hasOriginal: true }));
    await user.click(screen.getByRole('button', { name: 'Restore original' }));
    expect(await screen.findByText('The original is gone.')).toBeInTheDocument();
  });

  it('opens the image editor and closes everything after saving there', async () => {
    usedIn([]);
    api.answer('POST /media/7/edit', 200, makeFile());
    const { user, onClose } = renderDetails();
    await user.click(screen.getByRole('button', { name: 'Edit image' }));
    const editor = screen.getByRole('dialog', { name: 'Edit choir.jpg' });
    await user.click(within(editor).getByRole('button', { name: 'Turn right' }));
    await user.click(within(editor).getByRole('button', { name: 'Save image' }));
    await waitFor(() => expect(onClose).toHaveBeenCalled());
  });

  it('goes back to the details when the image editor is cancelled', async () => {
    usedIn([]);
    const { user, onClose } = renderDetails();
    await user.click(screen.getByRole('button', { name: 'Edit image' }));
    await user.click(within(screen.getByRole('dialog', { name: 'Edit choir.jpg' })).getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog', { name: 'Edit choir.jpg' })).not.toBeInTheDocument());
    expect(onClose).not.toHaveBeenCalled();
  });
});
