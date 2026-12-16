import type { Values } from '../types';
import type { ControlProps } from './controlTypes';
import { GroupBox } from './fields.styles';
import { SubFields } from './SubFields';

export const GroupControl = ({ field, value, onChange }: ControlProps) => (
  <GroupBox>
    <SubFields subFields={field.subFields ?? []} values={(value as Values | null) ?? {}} onChange={onChange} />
  </GroupBox>
);
