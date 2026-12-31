import { vi } from 'vitest';

export interface PickedImage {
  id: number;
  url: string;
  sizes?: Partial<Record<'thumbnail' | 'large', { url: string }>>;
}

export const stubMediaLibrary = (picked: PickedImage) => {
  const opened: { title: string }[] = [];
  const media = vi.fn((options: { title: string }) => {
    let onSelect = () => undefined as void;
    return {
      on: (_event: 'select', callback: () => void) => {
        onSelect = callback;
      },
      open: () => {
        opened.push(options);
        onSelect();
      },
      state: () => ({ get: () => ({ first: () => ({ toJSON: () => picked }) }) }),
    };
  });
  window.wp = { media };
  return { media, opened, remove: () => delete window.wp };
};
