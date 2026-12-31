import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { type FakeApi, fakeApi } from '../test/fakeApi';
import { makeFile, renderPage } from '../test/pagesFixtures';
import { ImageEditor } from './ImageEditor';

class LoadingImage {
  onload: (() => void) | null = null;
  naturalWidth = 1200;
  naturalHeight = 800;
  set src(_address: string) {
    queueMicrotask(() => this.onload?.());
  }
}

const drawing = () => ({
  setTransform: vi.fn(),
  clearRect: vi.fn(),
  translate: vi.fn(),
  scale: vi.fn(),
  rotate: vi.fn(),
  drawImage: vi.fn(),
});

let api: FakeApi;
let context: ReturnType<typeof drawing>;
beforeEach(() => {
  api = fakeApi();
  context = drawing();
  vi.stubGlobal('Image', LoadingImage);
  vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(context as unknown as CanvasRenderingContext2D);
  vi.spyOn(HTMLCanvasElement.prototype, 'getBoundingClientRect').mockReturnValue({ x: 0, y: 0, left: 0, top: 0, width: 600, height: 400, right: 600, bottom: 400, toJSON: () => undefined });
  HTMLElement.prototype.setPointerCapture = vi.fn();
});

const renderEditor = () => {
  const onClose = vi.fn();
  const onSaved = vi.fn();
  return { onClose, onSaved, ...renderPage('/media', <ImageEditor file={makeFile()} onClose={onClose} onSaved={onSaved} />) };
};

const editor = () => screen.getByRole('dialog', { name: 'Edit choir.jpg' });
const tool = (name: string) => within(editor()).getByRole('button', { name });
const frame = () => screen.findByRole('group', { name: 'Part to keep. The arrow keys move it; with Shift they change its size.' });
const outcome = () => screen.getByText(/^The image will be/);
const answerSave = () => api.answer('POST /media/7/edit', 200, makeFile());

describe('ImageEditor', () => {
  it('draws the image and keeps all of it as it starts', async () => {
    renderEditor();
    expect(await frame()).toHaveStyle({ left: '0%', top: '0%', width: '100%', height: '100%' });
    expect(context.drawImage).toHaveBeenCalled();
    expect(outcome()).toHaveTextContent('The image will be 1200 × 800 pixels.');
  });

  it('saves nothing but a turn when only turned', async () => {
    answerSave();
    const { user, onSaved } = renderEditor();
    await frame();
    await user.click(tool('Turn right'));
    expect(outcome()).toHaveTextContent('800 × 1200');
    expect(context.rotate).toHaveBeenLastCalledWith(Math.PI / 2);
    await user.click(tool('Save image'));
    await waitFor(() => expect(onSaved).toHaveBeenCalled());
    expect(api.sent('POST /media/7/edit')).toEqual([{ rotate: 90, flipH: false, flipV: false }]);
    expect(await screen.findByText('Image saved. The original is kept and can be brought back.')).toBeInTheDocument();
  });

  it('turns left and mirrors both ways', async () => {
    answerSave();
    const { user } = renderEditor();
    await frame();
    await user.click(tool('Turn left'));
    await user.click(tool('Mirror left to right'));
    await user.click(tool('Upside down'));
    expect(tool('Mirror left to right')).toHaveAttribute('aria-pressed', 'true');
    expect(context.scale).toHaveBeenLastCalledWith(-1, -1);
    await user.click(tool('Save image'));
    await waitFor(() => expect(api.sent('POST /media/7/edit')).toEqual([{ rotate: 270, flipH: true, flipV: true }]));
  });

  it('fits the largest square when that shape is chosen, and crops to it', async () => {
    answerSave();
    const { user } = renderEditor();
    await frame();
    await user.click(within(editor()).getByRole('button', { name: '1:1' }));
    expect(outcome()).toHaveTextContent('800 × 800');
    await user.click(tool('Save image'));
    await waitFor(() => expect(api.sent('POST /media/7/edit')[0]).toMatchObject({ crop: { x: expect.closeTo(1 / 6), y: 0, width: expect.closeTo(2 / 3), height: 1 } }));
  });

  it('makes the image smaller to a width, keeping its shape', async () => {
    answerSave();
    const { user } = renderEditor();
    await frame();
    await user.type(screen.getByLabelText('Width in pixels'), '600');
    expect(outcome()).toHaveTextContent('600 × 400');
    await user.click(tool('Save image'));
    await waitFor(() => expect(api.sent('POST /media/7/edit')[0]).toMatchObject({ width: 600 }));
  });

  it('makes the part to keep smaller by pulling a corner', async () => {
    renderEditor();
    const part = await frame();
    const corner = part.firstElementChild as HTMLElement;
    fireEvent.pointerDown(corner, { pointerId: 1, clientX: 0, clientY: 0 });
    fireEvent.pointerMove(part, { pointerId: 1, clientX: 300, clientY: 200 });
    fireEvent.pointerUp(part, { pointerId: 1 });
    expect(part).toHaveStyle({ left: '50%', top: '50%', width: '50%', height: '50%' });
    fireEvent.pointerMove(part, { pointerId: 1, clientX: 0, clientY: 0 });
    expect(part).toHaveStyle({ left: '50%' });
  });

  it('moves and sizes the part to keep with the arrow keys', async () => {
    const { user } = renderEditor();
    const part = await frame();
    part.focus();
    await user.keyboard('{Shift>}{ArrowLeft}{ArrowUp}{/Shift}');
    expect(outcome()).toHaveTextContent('1188 × 792');
    await user.keyboard('{ArrowRight}{ArrowDown}');
    expect(part).toHaveStyle({ left: '1%', top: '1%' });
    await user.keyboard('a');
    expect(part).toHaveStyle({ left: '1%', top: '1%' });
  });

  it('starts again from the image as it was', async () => {
    const { user } = renderEditor();
    await frame();
    await user.click(tool('Turn right'));
    await user.click(within(editor()).getByRole('button', { name: '16:9' }));
    await user.type(screen.getByLabelText('Width in pixels'), '300');
    await user.click(tool('Start again'));
    expect(outcome()).toHaveTextContent('1200 × 800');
    expect(screen.getByLabelText('Width in pixels')).toHaveValue(null);
    expect(within(editor()).getByRole('button', { name: 'Free' })).toHaveAttribute('aria-pressed', 'true');
  });

  it('tells when saving fails and stays open', async () => {
    api.answer('POST /media/7/edit', 500, { message: 'The image could not be edited.' });
    const { user, onSaved } = renderEditor();
    await frame();
    await user.click(tool('Turn right'));
    await user.click(tool('Save image'));
    expect(await screen.findByText('The image could not be edited.')).toBeInTheDocument();
    expect(onSaved).not.toHaveBeenCalled();
  });

  it('closes on Cancel', async () => {
    const { user, onClose } = renderEditor();
    await user.click(tool('Cancel'));
    expect(onClose).toHaveBeenCalled();
  });
});
