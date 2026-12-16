import ExpandIcon from '@mui/icons-material/KeyboardArrowDownOutlined';
import CollapsedIcon from '@mui/icons-material/KeyboardArrowRightOutlined';
import Typography from '@mui/material/Typography';
import type { ReactNode } from 'react';
import { formatValue } from '../format';
import type { SubField, Values } from '../types';
import { useFieldContext } from './FieldContext';
import { BlockBody, BlockRow, BlockTitle, BlockTop } from './fields.styles';
import { SubFields } from './SubFields';

interface BlockRowControlProps {
  title: string;
  subFields: SubField[];
  values: Values;
  isOpen: boolean;
  onToggle: () => void;
  onChange: (values: Values) => void;
  tools: ReactNode;
}

export const BlockRowControl = ({ title, subFields, values, isOpen, onToggle, onChange, tools }: BlockRowControlProps) => {
  const { references } = useFieldContext();
  const preview = subFields.map((subField) => (['image', 'true_false'].includes(subField.type) ? '' : formatValue(subField, values[subField.key], references))).find(Boolean);
  return (
    <BlockRow>
      <BlockTop>
        <BlockTitle type="button" aria-expanded={isOpen} onClick={onToggle}>
          {isOpen ? <ExpandIcon fontSize="small" /> : <CollapsedIcon fontSize="small" />}
          <Typography variant="subtitle2" component="span" noWrap>
            {title}
          </Typography>
          <Typography variant="body2" component="span" color="textSecondary">
            {preview?.slice(0, 120)}
          </Typography>
        </BlockTitle>
        {tools}
      </BlockTop>
      {isOpen && (
        <BlockBody>
          <SubFields subFields={subFields} values={values} onChange={onChange} />
        </BlockBody>
      )}
    </BlockRow>
  );
};
