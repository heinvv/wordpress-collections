import { screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { fakeApi, type FakeApi } from '../test/fakeApi';
import { renderField } from '../test/fieldsHarness';
import type { MediaFile } from '../types';
import { makeField } from './fixtures';

const makeFile = (id: number, overrides: Partial<MediaFile> = {}): MediaFile => ({
  id,
  title: `Photo ${id}`,
  fileName: `photo-${id}.jpg`,
  alt: `Alt ${id}`,
  isImage: true,
  mime: 'image/jpeg',
  url: `https://example.test/photo-${id}.jpg`,
  thumbnail: `https://example.test/photo-${id}-150.jpg`,
  large: null,
  width: 800,
  height: 600,
  size: '80 KB',
  ...overrides,
});

const library = (files: MediaFile[]) => ({ files, total: files.length, pages: 1, months: [], folders: [] });

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
  api.answer('GET /media?kind=image&search=&page=1', 200, library([makeFile(1), makeFile(2), makeFile(3)]));
  api.answer('GET /media?kind=all&search=&page=1', 200, library([makeFile(7, { fileName: 'menu.pdf', isImage: false, mime: 'application/pdf', thumbnail: null })]));
});

const pickInDialog = async (user: ReturnType<typeof renderField>['user'], fileNames: string[]) => {
  const dialog = await screen.findByRole('dialog');
  for (const fileName of fileNames) {
    await user.click(await within(dialog).findByRole('button', { name: new RegExp(fileName) }));
  }
  await user.click(within(dialog).getByRole('button', { name: /^Use / }));
  await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
};

describe('ImageControl', () => {
  const image = makeField({ type: 'image', label: 'Poster' });

  it('picks an image from the library and shows it', async () => {
    const { user, lastValue } = renderField(image, null);
    await user.click(screen.getByRole('button', { name: 'Add image' }));
    expect(await screen.findByRole('dialog', { name: 'Choose an image' })).toBeInTheDocument();
    await pickInDialog(user, ['photo-2.jpg']);
    expect(lastValue()).toBe(2);
    expect(screen.getByRole('img', { name: 'Alt 2' })).toHaveAttribute('src', 'https://example.test/photo-2-150.jpg');
  });

  it('removes the image', async () => {
    const { user, lastValue } = renderField(image, 1, { references: { media: { 1: makeFile(1) } } });
    await user.click(screen.getByRole('button', { name: 'Remove image' }));
    expect(lastValue()).toBeNull();
    expect(screen.getByRole('button', { name: 'Add image' })).toBeInTheDocument();
  });

  it('swaps the image for another one', async () => {
    const { user, lastValue } = renderField(image, 1, { references: { media: { 1: makeFile(1) } } });
    await user.click(screen.getByRole('button', { name: 'Choose another image' }));
    await pickInDialog(user, ['photo-3.jpg']);
    expect(lastValue()).toBe(3);
  });

  it('shows the title of an image without alternative text', () => {
    renderField(image, 1, { references: { media: { 1: makeFile(1, { alt: '' }) } } });
    expect(screen.getByRole('img', { name: 'Photo 1' })).toBeInTheDocument();
  });
});

describe('GalleryControl', () => {
  const gallery = makeField({ type: 'gallery', label: 'Photos', max: 3 });
  const media = { 1: makeFile(1), 2: makeFile(2), 3: makeFile(3) };

  it('adds several photos, without the ones it already has', async () => {
    const { user, lastValue } = renderField(gallery, [1], { references: { media } });
    expect(screen.getByText('1 of at most 3')).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Add photos' }));
    expect(await screen.findByRole('dialog', { name: 'Choose photos' })).toBeInTheDocument();
    await pickInDialog(user, ['photo-1.jpg', 'photo-2.jpg']);
    expect(lastValue()).toEqual([1, 2]);
    expect(screen.getByText('2 of at most 3')).toBeInTheDocument();
  });

  it('stops offering to add once it is full', () => {
    renderField(gallery, [1, 2, 3], { references: { media } });
    expect(screen.queryByRole('button', { name: 'Add photos' })).not.toBeInTheDocument();
  });

  it('moves photos forward and back', async () => {
    const { user, lastValue } = renderField(gallery, [1, 2, 3], { references: { media } });
    expect(screen.getByRole('button', { name: 'Move photo 1 forward' })).toBeDisabled();
    expect(screen.getByRole('button', { name: 'Move photo 3 back' })).toBeDisabled();
    await user.click(screen.getByRole('button', { name: 'Move photo 1 back' }));
    expect(lastValue()).toEqual([2, 1, 3]);
    await user.click(screen.getByRole('button', { name: 'Move photo 3 forward' }));
    expect(lastValue()).toEqual([2, 3, 1]);
  });

  it('removes photos, and gives nothing once the last one is gone', async () => {
    const { user, lastValue } = renderField(makeField({ type: 'gallery', label: 'Photos' }), [1, 2], { references: { media } });
    expect(screen.queryByText(/of at most/)).not.toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Remove photo 1' }));
    expect(lastValue()).toEqual([2]);
    await user.click(screen.getByRole('button', { name: 'Remove photo 1' }));
    expect(lastValue()).toBeNull();
  });
});

describe('FileControl', () => {
  const file = makeField({ type: 'file', label: 'Menu' });

  it('chooses a file of any kind and links to it', async () => {
    const { user, lastValue } = renderField(file, null);
    await user.click(screen.getByRole('button', { name: 'Choose file' }));
    expect(await screen.findByRole('dialog', { name: 'Choose a file' })).toBeInTheDocument();
    await pickInDialog(user, ['menu.pdf']);
    expect(lastValue()).toBe(7);
    expect(screen.getByRole('link', { name: 'menu.pdf' })).toHaveAttribute('href', 'https://example.test/photo-7.jpg');
  });

  it('shows the number of a file it knows nothing more about', () => {
    renderField(file, 12);
    expect(screen.getByText('#12')).toBeInTheDocument();
  });

  it('removes or swaps the file', async () => {
    const { user, lastValue } = renderField(file, 7, { references: { media: { 7: makeFile(7, { fileName: 'menu.pdf' }) } } });
    await user.click(screen.getByRole('button', { name: 'Choose another file' }));
    expect(await screen.findByRole('dialog')).toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    await user.click(screen.getByRole('button', { name: 'Remove file' }));
    expect(lastValue()).toBeNull();
  });
});
