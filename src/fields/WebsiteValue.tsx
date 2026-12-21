import UndoIcon from '@mui/icons-material/UndoOutlined';
import Button from '@mui/material/Button';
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
    <WebsiteBar role="note" aria-label={`${field.label} on the website`}>
      {images.length > 0 && (
        <WebsiteImages>
          {images.map((file) => (
            <img key={file.id} src={file.thumbnail ?? ''} alt={file.alt || file.fileName} />
          ))}
        </WebsiteImages>
      )}
      <p>
        <strong>On the website{images.length > 0 ? '' : ':'}</strong> {images.length > 0 ? null : text || 'Empty'}
        {looksTheSame && images.length === 0 && ' (other details)'}
      </p>
      {onUse && (
        <Button size="small" startIcon={<UndoIcon />} aria-label={`Use this for ${field.label}`} onClick={onUse}>
          Use this
        </Button>
      )}
    </WebsiteBar>
  );
};
