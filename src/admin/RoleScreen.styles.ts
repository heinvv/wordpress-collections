import { styled } from '@mui/material/styles';
import { color } from '../design/tokens';

export const Capability = styled('code')(({ theme }) => ({ ...theme.typography.code, color: color.textSecondary, marginLeft: 4 }));

export const Group = styled('fieldset')({ border: 0, margin: 0, padding: 0, minWidth: 0 });

export const Granted = styled('span', { shouldForwardProp: (prop) => prop !== 'isGranted' })<{ isGranted: boolean }>(({ isGranted }) => ({
  color: isGranted ? color.ink : color.textSecondary,
}));
