import { __, _n, sprintf } from '@wordpress/i18n';
import type { MediaFile, MediaLimits } from '../types';

const formatSize = (bytes: number): string => (bytes >= 1024 * 1024 ? sprintf(/* translators: %s: a size in megabytes */ __('%s MB', 'collections-dashboard'), String(Math.round((bytes / 1024 / 1024) * 10) / 10)) : sprintf(/* translators: %s: a size in kilobytes */ __('%s KB', 'collections-dashboard'), String(Math.round(bytes / 1024))));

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
    return sprintf(/* translators: %s: a list of file extensions */ __('Only %s', 'collections-dashboard'), allowed.join(', '));
  }
  const { width, height } = file;
  const bytes = file.bytes ?? 0;
  if (limits.minWidth && width && width < limits.minWidth) {
    return sprintf(/* translators: %d: a number of pixels */ _n('At least %d pixel wide', 'At least %d pixels wide', limits.minWidth, 'collections-dashboard'), limits.minWidth);
  }
  if (limits.minHeight && height && height < limits.minHeight) {
    return sprintf(/* translators: %d: a number of pixels */ _n('At least %d pixel high', 'At least %d pixels high', limits.minHeight, 'collections-dashboard'), limits.minHeight);
  }
  if (limits.maxWidth && width > limits.maxWidth) {
    return sprintf(/* translators: %d: a number of pixels */ _n('At most %d pixel wide', 'At most %d pixels wide', limits.maxWidth, 'collections-dashboard'), limits.maxWidth);
  }
  if (limits.maxHeight && height > limits.maxHeight) {
    return sprintf(/* translators: %d: a number of pixels */ _n('At most %d pixel high', 'At most %d pixels high', limits.maxHeight, 'collections-dashboard'), limits.maxHeight);
  }
  if (limits.minSize && bytes && bytes < limits.minSize) {
    return sprintf(/* translators: %s: a file size, such as 2 MB */ __('At least %s', 'collections-dashboard'), formatSize(limits.minSize));
  }
  if (limits.maxSize && bytes > limits.maxSize) {
    return sprintf(/* translators: %s: a file size, such as 2 MB */ __('At most %s', 'collections-dashboard'), formatSize(limits.maxSize));
  }
  return null;
};
