/** The part of an image to keep: position and size as parts of the whole (0 to 1), of the image after turning. */
export interface Crop {
  x: number;
  y: number;
  width: number;
  height: number;
}

export type Handle = 'move' | 'nw' | 'ne' | 'sw' | 'se';

export const fullCrop: Crop = { x: 0, y: 0, width: 1, height: 1 };

export const isFull = (crop: Crop) => crop.x <= 0.001 && crop.y <= 0.001 && crop.width >= 0.999 && crop.height >= 0.999;

const smallest = 0.05;
const clamp = (value: number, low: number, high: number) => Math.min(high, Math.max(low, value));

interface DragInput {
  handle: Handle;
  crop: Crop;
  /** How far the pointer went, as parts of the image's width and height. */
  dx: number;
  dy: number;
  /** Width to height in pixels, or null for any shape. */
  ratio: number | null;
  size: { width: number; height: number };
  /** Make the largest frame of the ratio that fits, centred: when a shape is chosen. */
  fit?: boolean;
}

/** The frame after moving it, or after pulling one of its corners. It always stays on the image. */
export const cropAfterDrag = ({ handle, crop, dx, dy, ratio, size, fit = false }: DragInput): Crop => {
  // A ratio in pixels as a ratio in parts: height part = width part × image width ÷ (image height × ratio).
  const heightFor = (width: number) => (ratio ? (width * size.width) / (size.height * ratio) : null);
  if (fit && ratio) {
    let width = 1;
    let height = heightFor(1) ?? 1;
    if (height > 1) {
      width = 1 / height;
      height = 1;
    }
    return { x: (1 - width) / 2, y: (1 - height) / 2, width, height };
  }
  if (handle === 'move') {
    return { ...crop, x: clamp(crop.x + dx, 0, 1 - crop.width), y: clamp(crop.y + dy, 0, 1 - crop.height) };
  }
  const fromLeft = handle === 'nw' || handle === 'sw';
  const fromTop = handle === 'nw' || handle === 'ne';
  const right = crop.x + crop.width;
  const bottom = crop.y + crop.height;
  const roomX = fromLeft ? right : 1 - crop.x;
  const roomY = fromTop ? bottom : 1 - crop.y;
  let width = clamp(crop.width + (fromLeft ? -dx : dx), smallest, roomX);
  let height = heightFor(width) ?? clamp(crop.height + (fromTop ? -dy : dy), smallest, roomY);
  if (height > roomY) {
    // Too tall for the room left: as tall as fits, and as wide as the ratio then allows.
    height = roomY;
    width = ratio ? (height * size.height * ratio) / size.width : width;
  }
  return { x: fromLeft ? right - width : crop.x, y: fromTop ? bottom - height : crop.y, width, height };
};

/** The size in pixels the image ends up: the part kept, scaled down to a width when one is given. */
export const resultSize = (size: { width: number; height: number }, crop: Crop, width: number) => {
  const keptWidth = Math.round(size.width * crop.width);
  const keptHeight = Math.round(size.height * crop.height);
  if (width > 0 && width < keptWidth) {
    return { width, height: Math.round((keptHeight * width) / keptWidth) };
  }
  return { width: keptWidth, height: keptHeight };
};
