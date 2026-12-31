import { styled } from '@mui/material/styles';
import { color, font, radius } from '../design/tokens';

export const KeyButton = styled('button')(({ theme }) => ({
  display: 'inline-flex',
  alignItems: 'center',
  gap: theme.spacing(0.75),
  minWidth: 0,
  maxWidth: '100%',
  minHeight: 24,
  padding: '2px 8px',
  border: `1px solid ${color.line}`,
  borderRadius: radius.item,
  backgroundColor: color.background,
  color: color.inkSoft,
  fontFamily: font.code,
  fontSize: 11.5,
  lineHeight: 1.4,
  cursor: 'pointer',
  '&:hover': { borderColor: color.lineStrong, color: color.ink },
  '&:focus-visible': { outline: `2px solid ${color.ink}`, outlineOffset: 1 },
  '& svg': { flex: 'none', fontSize: 13, color: color.textSecondary },
}));

export const KeyText = styled('span')({ minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' });
