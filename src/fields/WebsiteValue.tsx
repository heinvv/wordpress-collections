import UndoIcon from '@mui/icons-material/UndoOutlined';
import Button from '@mui/material/Button';
import { __, sprintf } from '@wordpress/i18n';
import { formatDetailed } from '../format';
import type { Field, MediaFile, SubField } from '../types';
import { useFieldContext } from './FieldContext';
import { WebsiteBar, WebsiteImages } from './fields.styles';

const mostImages = 6;

interface WebsiteValueProps {
  field: Field | SubField;
  /** The value on the website. */
  value: unknown;
  /** The value in the form. */
  current: unknown;
  /** Puts the value of the website back in the form. Left out for people who may only look. */
  onUse?: () => void;
}

/** Under a field with a waiting change: what the website shows now, and a button to go back to it. */
export const WebsiteValue = ({ field, value, current, onUse }: WebsiteValueProps) => {
  const { references } = useFieldContext();
  const text = formatDetailed(field, value, references);
  const looksTheSame = text !== '' && text === formatDetailed(field, current, references);
  const images =
    field.type === 'image' || field.type === 'gallery'
      ? [value]
          .flat()
          .map((id) => references.media[String(id)])
          .filter((file): file is MediaFile => Boolean(file?.thumbnail))
          .slice(0, mostImages)
      : [];

  return (
    <WebsiteBar role="note" aria-label={sprintf(/* translators: %s: a field */ __('%s on the website', 'collections-dashboard'), field.label)}>
      {images.length > 0 && (
        <WebsiteImages>
          {images.map((file) => (
            <img key={file.id} src={file.thumbnail ?? ''} alt={file.alt || file.fileName} />
          ))}
        </WebsiteImages>
      )}
      <p>
        <strong>{images.length > 0 ? __('On the website', 'collections-dashboard') : __('On the website:', 'collections-dashboard')}</strong> {images.length > 0 ? null : text || __('Empty', 'collections-dashboard')}
        {looksTheSame && images.length === 0 && ` ${__('(other details)', 'collections-dashboard')}`}
      </p>
      {onUse && (
        <Button size="small" startIcon={<UndoIcon />} aria-label={sprintf(/* translators: %s: a field */ __('Use this for %s', 'collections-dashboard'), field.label)} onClick={onUse}>
          {__('Use this', 'collections-dashboard')}
        </Button>
      )}
    </WebsiteBar>
  );
};
