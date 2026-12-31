import { screen, waitFor, within } from '@testing-library/react';
import { useState } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { imageFile, makeMediaFile, mediaPage, renderInApp } from '../test/componentsHarness';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import type { MediaFile } from '../types';
import { MediaPicker } from './MediaPicker';
import { MediaPickerDialog, type MediaPickerProps } from './MediaPickerDialog';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const sunset = makeMediaFile();
const beach = makeMediaFile({ id: 2, fileName: 'beach.jpg', alt: 'A beach' });
const tiny = makeMediaFile({ id: 3, fileName: 'tiny.jpg', alt: 'A tiny image', width: 100, height: 100 });

const imagesPage = (page: number, search = '') => `GET /media?kind=image&search=${search}&page=${page}`;

const renderPicker = (props: Partial<MediaPickerProps> = {}) => {
  const onPick = vi.fn<(files: MediaFile[]) => void>();
  const onClose = vi.fn();
  const rendered = renderInApp(<MediaPickerDialog isOpen kind="image" onClose={onClose} onPick={onPick} {...props} />);
  return { onPick, onClose, ...rendered };
};

const tile = (name: RegExp) => screen.getByRole('button', { name });

describe('MediaPickerDialog', () => {
  it('picks one image and hands it over', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset, beach]));
    const { user, onPick, onClose } = renderPicker();
    expect(screen.getByRole('dialog', { name: 'Choose an image' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Use this file' })).toBeDisabled();

    await user.click(await screen.findByRole('button', { name: /sunset/ }));
    await user.click(tile(/beach/));
    expect(tile(/sunset/)).toHaveAttribute('aria-pressed', 'false');
    expect(tile(/beach/)).toHaveAttribute('aria-pressed', 'true');

    await user.click(screen.getByRole('button', { name: 'Use this file' }));
    expect(onPick).toHaveBeenCalledWith([beach]);
    expect(onClose).toHaveBeenCalled();
  });

  it('picks several photos, and unpicks one on a second click', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset, beach, tiny]));
    const { user, onPick } = renderPicker({ isMultiple: true });
    expect(screen.getByRole('dialog', { name: 'Choose photos' })).toBeInTheDocument();
    await user.click(await screen.findByRole('button', { name: /beach/ }));
    await user.click(tile(/sunset/));
    await user.click(tile(/tiny/));
    await user.click(tile(/tiny/));

    await user.click(screen.getByRole('button', { name: 'Use 2 files' }));
    expect(onPick).toHaveBeenCalledWith([beach, sunset]);
  });

  it('shows files outside the limits but does not let them be picked', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset, tiny]));
    renderPicker({ limits: { minWidth: 600 } });
    expect(await screen.findByRole('button', { name: /tiny/ })).toBeDisabled();
    expect(tile(/tiny/)).toHaveTextContent('At least 600 pixels wide');
    expect(tile(/sunset/)).toBeEnabled();
  });

  it('searches, and starts again from the first page', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset], 2));
    api.answer(imagesPage(2), 200, mediaPage([beach], 2));
    api.answer(imagesPage(1, 'tiny'), 200, mediaPage([tiny]));
    const { user } = renderPicker();
    await screen.findByRole('button', { name: /sunset/ });
    expect(screen.getByRole('button', { name: 'Previous' })).toBeDisabled();

    await user.click(screen.getByRole('button', { name: 'Next' }));
    expect(await screen.findByRole('button', { name: /beach/ })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Next' })).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Previous' }));
    expect(await screen.findByRole('button', { name: /sunset/ })).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Next' }));
    await screen.findByRole('button', { name: /beach/ });

    await user.type(screen.getByLabelText('Search files'), 'tiny');
    expect(await screen.findByRole('button', { name: /tiny/ })).toBeInTheDocument();
    expect(api.routes()).toContain(imagesPage(1, 'tiny'));
    expect(screen.queryByRole('button', { name: 'Next' })).not.toBeInTheDocument();
  });

  it('says when no files are found', async () => {
    api.answer('GET /media?kind=all&search=&page=1', 200, mediaPage([]));
    renderPicker({ kind: 'all' });
    expect(screen.getByRole('dialog', { name: 'Choose a file' })).toBeInTheDocument();
    expect(await screen.findByText('No files found')).toBeInTheDocument();
  });

  it('says when the files did not load', async () => {
    api.answer(imagesPage(1), 500, { message: 'The library is not there.' });
    renderPicker();
    expect(await screen.findByRole('alert')).toHaveTextContent('The library is not there.');
  });

  it('picks what was just uploaded, and says when it does not fit', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset]));
    api.answerWith('POST /media', (form) => {
      const name = ((form as FormData).get('file') as File).name;
      return [200, name === 'tiny.png' ? makeMediaFile({ id: 8, fileName: 'tiny.png', width: 10 }) : makeMediaFile({ id: 9, fileName: 'big.png' })];
    });
    const { user, onPick } = renderPicker({ isMultiple: true, limits: { minWidth: 600 } });
    await screen.findByRole('button', { name: /sunset/ });
    await user.click(tile(/sunset/));

    await user.upload(document.querySelector<HTMLInputElement>('input[type="file"]')!, [imageFile('tiny.png'), imageFile('big.png')]);
    await waitFor(() => expect(screen.getByRole('alert', { hidden: true })).toHaveTextContent('tiny.png is uploaded, but it does not fit here: At least 600 pixels wide.'));

    await user.click(screen.getByRole('button', { name: 'Use 2 files' }));
    expect(onPick.mock.calls[0][0].map(({ id }) => id)).toEqual([1, 9]);
  });

  it('keeps only one upload where only one file can go', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset]));
    api.answer('POST /media', 200, beach);
    const { user, onPick } = renderPicker();
    await user.click(await screen.findByRole('button', { name: /sunset/ }));
    await user.upload(document.querySelector<HTMLInputElement>('input[type="file"]')!, imageFile());
    await screen.findByRole('alert', { hidden: true });

    await user.click(screen.getByRole('button', { name: 'Use this file' }));
    expect(onPick).toHaveBeenCalledWith([beach]);
  });

  it('closes without picking', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset]));
    const { user, onPick, onClose } = renderPicker();
    await user.click(screen.getByRole('button', { name: 'Cancel' }));
    expect(onClose).toHaveBeenCalled();
    expect(onPick).not.toHaveBeenCalled();
  });
});

const PickerBehindAButton = ({ onPick }: { onPick: (files: MediaFile[]) => void }) => {
  const [isOpen, setIsOpen] = useState(false);
  return (
    <>
      <button type="button" onClick={() => setIsOpen(true)}>
        Choose
      </button>
      <MediaPicker isOpen={isOpen} kind="image" onClose={() => setIsOpen(false)} onPick={onPick} />
    </>
  );
};

describe('MediaPicker', () => {
  it('loads nothing until it opens, and starts afresh each time', async () => {
    api.answer(imagesPage(1), 200, mediaPage([sunset]));
    const onPick = vi.fn();
    const { user } = renderInApp(<PickerBehindAButton onPick={onPick} />);
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    expect(api.calls).toEqual([]);

    await user.click(screen.getByRole('button', { name: 'Choose' }));
    const dialog = await screen.findByRole('dialog', { name: 'Choose an image' });
    await user.click(await within(dialog).findByRole('button', { name: /sunset/ }));
    await user.click(within(dialog).getByRole('button', { name: 'Use this file' }));
    expect(onPick).toHaveBeenCalledWith([sunset]);
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());

    await user.click(screen.getByRole('button', { name: 'Choose' }));
    expect(await screen.findByRole('button', { name: /sunset/ })).toHaveAttribute('aria-pressed', 'false');
  });
});
