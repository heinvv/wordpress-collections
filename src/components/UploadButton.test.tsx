import { fireEvent, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { EntryContext } from '../fields/EntryContext';
import { imageFile, makeMediaFile, renderInApp, textFile } from '../test/componentsHarness';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { UploadButton } from './UploadButton';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const fileInput = () => document.querySelector<HTMLInputElement>('input[type="file"]')!;
const sentForm = (index: number) => api.sent('POST /media')[index] as FormData;

describe('UploadButton', () => {
  it('uploads the chosen files one by one, tells how it went and hands them on', async () => {
    const onUploaded = vi.fn();
    api.answerWith('POST /media', (form) => [200, makeMediaFile({ fileName: ((form as FormData).get('file') as File).name })]);
    const { user } = renderInApp(<UploadButton kind="all" isMultiple onUploaded={onUploaded} />);
    const click = vi.spyOn(fileInput(), 'click');
    await user.click(screen.getByRole('button', { name: 'Upload' }));
    expect(click).toHaveBeenCalled();

    await user.upload(fileInput(), [imageFile('a.png'), textFile('b.txt')]);

    expect(await screen.findByRole('alert')).toHaveTextContent('2 files uploaded');
    expect(onUploaded).toHaveBeenCalledWith([expect.objectContaining({ fileName: 'a.png' }), expect.objectContaining({ fileName: 'b.txt' })]);
    expect(api.routes()).toEqual(['POST /media', 'POST /media']);
    expect(sentForm(0).get('post')).toBeNull();
    expect(fileInput()).toHaveValue('');
  });

  it('attaches uploads to the entry being edited and puts them in the chosen folder', async () => {
    api.answer('POST /media', 200, makeMediaFile());
    const { user } = renderInApp(
      <EntryContext.Provider value={{ collection: 'event', id: 5, values: {} }}>
        <UploadButton kind="image" isMultiple={false} folder={7} />
      </EntryContext.Provider>,
    );
    expect(fileInput()).toHaveAttribute('accept', 'image/*');
    expect(fileInput()).not.toHaveAttribute('multiple');

    await user.upload(fileInput(), imageFile());

    expect(await screen.findByRole('alert')).toHaveTextContent('File uploaded');
    expect(sentForm(0).get('post')).toBe('5');
    expect(sentForm(0).get('folder')).toBe('7');
  });

  it('only uploads images where only images can go', async () => {
    api.answer('POST /media', 200, makeMediaFile());
    renderInApp(<UploadButton kind="image" isMultiple />);
    fireEvent.change(fileInput(), { target: { files: [textFile()] } });

    expect(await screen.findByRole('alert')).toHaveTextContent('Only images can go here. The other files were not uploaded.');
    expect(api.calls).toEqual([]);
  });

  it('tells the problem when the website refuses the file', async () => {
    api.answer('POST /media', 400, { code: 'too_big', message: 'This file is too big.' });
    const onUploaded = vi.fn();
    const { user } = renderInApp(<UploadButton kind="all" isMultiple={false} onUploaded={onUploaded} />);
    await user.upload(fileInput(), textFile());

    expect(await screen.findByRole('alert')).toHaveTextContent('This file is too big.');
    await waitFor(() => expect(screen.getByRole('button', { name: 'Upload' })).toBeEnabled());
    expect(onUploaded).not.toHaveBeenCalled();
  });

  it('is not there for someone who may not upload', () => {
    renderInApp(<UploadButton kind="all" isMultiple />, { canUpload: false });
    expect(screen.queryByRole('button', { name: 'Upload' })).not.toBeInTheDocument();
  });
});
