import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const VersionRow = styled('p')(({ theme }) => ({
  ...theme.typography.caption,
  margin: 0,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 0.5, 0, 1.5),
  color: color.textSecondary,
}));

/** Neutral on purpose: amber means "waiting to go live" and is used for nothing else. */
export const BetaTag = styled('span')({
  padding: '0 6px',
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.tag,
  color: color.inkSoft,
  fontSize: 11,
  fontWeight: 500,
  lineHeight: '18px',
  cursor: 'default',
});
