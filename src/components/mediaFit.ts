import type { MediaFile, MediaLimits } from '../types';

const formatSize = (bytes: number): string => (bytes >= 1024 * 1024 ? `${Math.round((bytes / 1024 / 1024) * 10) / 10} MB` : `${Math.round(bytes / 1024)} KB`);

/**
 * Why a file does not fit a field, or null when it does: the field's file types, then its
 * width, height and size limits. The server checks the same when the entry is saved.
 */
export const misfit = (file: MediaFile, limits: MediaLimits = {}, mimeTypes = ''): string | null => {
  const allowed = mimeTypes
    .split(',')
    .map((type) => type.trim().replace(/^\./, '').toLowerCase())
    .filter(Boolean);
  const extension = file.fileName.split('.').pop()?.toLowerCase() ?? '';
  if (allowed.length > 0 && !allowed.includes(extension)) {
    return `Only ${allowed.join(', ')}`;
  }
  const { width, height } = file;
  const bytes = file.bytes ?? 0;
  if (limits.minWidth && width && width < limits.minWidth) {
    return `At least ${limits.minWidth} pixels wide`;
  }
  if (limits.minHeight && height && height < limits.minHeight) {
    return `At least ${limits.minHeight} pixels high`;
  }
  if (limits.maxWidth && width > limits.maxWidth) {
    return `At most ${limits.maxWidth} pixels wide`;
  }
  if (limits.maxHeight && height > limits.maxHeight) {
    return `At most ${limits.maxHeight} pixels high`;
  }
  if (limits.minSize && bytes && bytes < limits.minSize) {
    return `At least ${formatSize(limits.minSize)}`;
  }
  if (limits.maxSize && bytes > limits.maxSize) {
    return `At most ${formatSize(limits.maxSize)}`;
  }
  return null;
};
