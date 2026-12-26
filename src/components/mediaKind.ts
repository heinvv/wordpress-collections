import type { MediaFile } from '../types';

export type MediaKind = 'image' | 'video' | 'audio' | 'pdf' | 'other';

/** What a file is, for its preview and icon. */
export const mediaKind = (file: Pick<MediaFile, 'isImage' | 'mime' | 'fileName'>): MediaKind => {
  if (file.isImage) {
    return 'image';
  }
  const mime = file.mime ?? '';
  if (mime.startsWith('video/')) {
    return 'video';
  }
  if (mime.startsWith('audio/')) {
    return 'audio';
  }
  if (mime === 'application/pdf' || /\.pdf$/i.test(file.fileName)) {
    return 'pdf';
  }
  return 'other';
};
