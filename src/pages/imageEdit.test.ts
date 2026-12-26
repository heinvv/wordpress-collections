import { describe, expect, it } from 'vitest';
import { cropAfterDrag, fullCrop, isFull, resultSize } from './imageEdit';

const size = { width: 400, height: 200 };

describe('cropAfterDrag', () => {
  it('moves the frame but keeps it on the image', () => {
    const crop = { x: 0.5, y: 0.5, width: 0.4, height: 0.4 };
    expect(cropAfterDrag({ handle: 'move', crop, dx: 0.5, dy: -0.8, ratio: null, size })).toEqual({ ...crop, x: 0.6, y: 0 });
  });

  it('pulls a corner, from the opposite corner', () => {
    const crop = cropAfterDrag({ handle: 'nw', crop: fullCrop, dx: 0.25, dy: 0.5, ratio: null, size });
    expect(crop).toEqual({ x: 0.25, y: 0.5, width: 0.75, height: 0.5 });
  });

  it('keeps a square square in pixels', () => {
    const crop = cropAfterDrag({ handle: 'se', crop: { x: 0, y: 0, width: 0.2, height: 0.4 }, dx: 0.1, dy: 0, ratio: 1, size });
    expect(crop.width * size.width).toBeCloseTo(crop.height * size.height);
  });

  it('fits the largest frame of a shape, centred', () => {
    const crop = cropAfterDrag({ handle: 'se', crop: fullCrop, dx: 0, dy: 0, ratio: 1, size, fit: true });
    expect(crop).toEqual({ x: 0.25, y: 0, width: 0.5, height: 1 });
  });
});

describe('resultSize', () => {
  it('is the part kept, scaled down to the width', () => {
    expect(resultSize(size, { x: 0, y: 0, width: 0.5, height: 1 }, 100)).toEqual({ width: 100, height: 100 });
    expect(resultSize(size, fullCrop, 0)).toEqual({ width: 400, height: 200 });
    expect(resultSize(size, fullCrop, 900)).toEqual({ width: 400, height: 200 });
    expect(isFull(fullCrop)).toBe(true);
  });
});
