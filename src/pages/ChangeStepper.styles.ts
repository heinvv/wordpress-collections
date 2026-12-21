import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const Stepper = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(0.5),
  paddingLeft: theme.spacing(1.5),
  paddingRight: theme.spacing(0.5),
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.control,
  whiteSpace: 'nowrap',
  '& > span + span': { marginInline: theme.spacing(0.5) },
}));

/** For screen readers only. */
export const HiddenText = styled('span')({ position: 'absolute', width: 1, height: 1, overflow: 'hidden', clipPath: 'inset(50%)', whiteSpace: 'nowrap' });
