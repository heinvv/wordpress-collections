import { describe, expect, it } from 'vitest';
import type { MediaFile } from '../types';
import { misfit } from './mediaFit';

const photo: MediaFile = {
  id: 1,
  title: 'Canola',
  fileName: 'canola.jpg',
  alt: '',
  isImage: true,
  url: '',
  thumbnail: null,
  large: null,
  width: 640,
  height: 480,
  size: '100 KB',
  bytes: 100 * 1024,
};

describe('misfit', () => {
  it('lets a file without limits through', () => {
    expect(misfit(photo)).toBeNull();
  });

  it('names the allowed file types', () => {
    expect(misfit(photo, {}, 'png, .webp')).toBe('Only png, webp');
    expect(misfit(photo, {}, 'JPG')).toBeNull();
  });

  it('names the first width, height or size limit that is not met', () => {
    expect(misfit(photo, { minWidth: 1200 })).toBe('At least 1200 pixels wide');
    expect(misfit(photo, { maxHeight: 400 })).toBe('At most 400 pixels high');
    expect(misfit(photo, { maxSize: 50 * 1024 })).toBe('At most 50 KB');
    expect(misfit(photo, { minWidth: 600, maxSize: 2 * 1024 * 1024 })).toBeNull();
  });
});
