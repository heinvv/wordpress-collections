import { fireEvent, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { imageFile, makeMediaFile, renderInApp } from '../test/componentsHarness';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { DropZone } from './DropZone';

let api: FakeApi;

beforeEach(() => {
  api = fakeApi();
});

const dragOfFiles = (files: File[] = []) => ({ dataTransfer: { types: ['Files'], files, dropEffect: 'none' } });
const dragOfText = { dataTransfer: { types: ['text/plain'], files: [], dropEffect: 'none' } };
const area = () => screen.getByText('The library').parentElement!;

describe('DropZone', () => {
  it('shows a hint while files are dragged over it, also over its children', () => {
    renderInApp(
      <DropZone kind="image">
        <p>The library</p>
      </DropZone>,
    );
    fireEvent.dragEnter(area(), dragOfFiles());
    fireEvent.dragEnter(screen.getByText('The library'), dragOfFiles());
    fireEvent.dragLeave(area(), dragOfFiles());
    expect(screen.getByText('Drop images to upload')).toBeInTheDocument();
    fireEvent.dragLeave(screen.getByText('The library'), dragOfFiles());
    expect(screen.queryByText('Drop images to upload')).not.toBeInTheDocument();
  });

  it('ignores dragged text', () => {
    renderInApp(
      <DropZone kind="all">
        <p>The library</p>
      </DropZone>,
    );
    fireEvent.dragEnter(area(), dragOfText);
    fireEvent.dragOver(area(), dragOfText);
    fireEvent.drop(area(), dragOfText);
    expect(screen.queryByText('Drop files to upload')).not.toBeInTheDocument();
    expect(api.calls).toEqual([]);
  });

  it('lets files be dropped and uploads them', async () => {
    const onUploaded = vi.fn();
    api.answer('POST /media', 200, makeMediaFile());
    renderInApp(
      <DropZone kind="all" onUploaded={onUploaded}>
        <p>The library</p>
      </DropZone>,
    );
    fireEvent.dragEnter(area(), dragOfFiles());
    expect(screen.getByText('Drop files to upload')).toBeInTheDocument();
    expect(fireEvent.dragOver(area(), dragOfFiles())).toBe(false);
    fireEvent.drop(area(), dragOfFiles([imageFile('a.png'), imageFile('b.png')]));

    expect(screen.queryByText('Drop files to upload')).not.toBeInTheDocument();
    expect(await screen.findByRole('alert')).toHaveTextContent('2 files uploaded');
    expect(onUploaded).toHaveBeenCalledOnce();
  });

  it('uploads only the first file where only one can go', async () => {
    api.answer('POST /media', 200, makeMediaFile());
    renderInApp(
      <DropZone kind="image" isMultiple={false}>
        <p>The library</p>
      </DropZone>,
    );
    fireEvent.drop(area(), dragOfFiles([imageFile('a.png'), imageFile('b.png')]));

    expect(await screen.findByRole('alert')).toHaveTextContent('File uploaded');
    expect(api.routes()).toEqual(['POST /media']);
    expect(((api.sent('POST /media')[0] as FormData).get('file') as File).name).toBe('a.png');
  });

  it('is only its children for someone who may not upload', () => {
    renderInApp(
      <DropZone kind="all">
        <p>The library</p>
      </DropZone>,
      { canUpload: false },
    );
    fireEvent.dragEnter(screen.getByText('The library'), dragOfFiles());
    expect(screen.queryByText('Drop files to upload')).not.toBeInTheDocument();
  });
});
