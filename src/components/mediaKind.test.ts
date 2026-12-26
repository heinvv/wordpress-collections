import { describe, expect, it } from 'vitest';
import { mediaKind } from './mediaKind';

describe('mediaKind', () => {
  it('tells images, video, audio and PDFs apart', () => {
    expect(mediaKind({ isImage: true, mime: 'image/jpeg', fileName: 'a.jpg' })).toBe('image');
    expect(mediaKind({ isImage: false, mime: 'video/mp4', fileName: 'a.mp4' })).toBe('video');
    expect(mediaKind({ isImage: false, mime: 'audio/mpeg', fileName: 'a.mp3' })).toBe('audio');
    expect(mediaKind({ isImage: false, mime: 'application/pdf', fileName: 'a.pdf' })).toBe('pdf');
    expect(mediaKind({ isImage: false, fileName: 'old.PDF' })).toBe('pdf');
    expect(mediaKind({ isImage: false, mime: 'application/zip', fileName: 'a.zip' })).toBe('other');
  });
});
