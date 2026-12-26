import { styled } from '@mui/material/styles';
import { color, font, radius } from '../design/tokens';

/** The editor inside a section, edge to edge, on a soft ground so the cards stand out as the form. */
export const Editor = styled('div')(({ theme }) => ({
  margin: theme.spacing(0, -3, -3),
  borderTop: `1px solid ${color.line}`,
  backgroundColor: color.subtle,
  borderRadius: `0 0 ${radius.panel} ${radius.panel}`,
  [theme.breakpoints.down('md')]: { margin: theme.spacing(0, -2, -2) },
}));

/** The columns of the list, in a strip above the form. */
export const ListStrip = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1.5, 3),
  borderBottom: `1px solid ${color.line}`,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(1.5, 2) },
}));

/** Which entry's form is shown, above everything else. */
export const EntryBar = styled(ListStrip)(({ theme }) => ({ gap: theme.spacing(2), backgroundColor: color.background, '& > span': { flex: '1 1 260px', maxWidth: 560 } }));

export const StripName = styled('span')(({ theme }) => ({ ...theme.typography.subtitle2, marginRight: theme.spacing(1) }));

export const StripHint = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary }));

/** The form and, beside it, the side column, as data managers see them. Under each other on a narrow screen. */
export const Columns = styled('div', { shouldForwardProp: (prop) => prop !== 'hasAside' })<{ hasAside: boolean }>(({ theme, hasAside }) => ({
  display: 'grid',
  gridTemplateColumns: hasAside ? 'minmax(0, 1fr) minmax(300px, 360px)' : 'minmax(0, 1fr)',
  gap: theme.spacing(3),
  padding: theme.spacing(3),
  [theme.breakpoints.down('md')]: { gridTemplateColumns: 'minmax(0, 1fr)', padding: theme.spacing(2) },
}));

export const Column = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(1.25), minWidth: 0 }));

export const ColumnName = styled('h3')(({ theme }) => ({
  ...theme.typography.caption,
  margin: 0,
  fontWeight: 600,
  letterSpacing: '0.08em',
  textTransform: 'uppercase',
  color: color.textSecondary,
}));

/** Where a field can be dropped in a column with no fields yet. */
export const EmptyColumn = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  padding: theme.spacing(2),
  border: `1px dashed ${color.dashed}`,
  borderRadius: theme.spacing(1),
  color: color.textSecondary,
  textAlign: 'center',
}));

export const Card = styled('div', { shouldForwardProp: (prop) => prop !== 'isDragged' })<{ isDragged: boolean }>(({ theme, isDragged }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  padding: theme.spacing(1, 1.25, 1.25),
  border: `1px solid ${color.line}`,
  borderRadius: theme.spacing(1),
  backgroundColor: color.background,
  opacity: isDragged ? 0.45 : 1,
}));

export const CardTop = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'center', gap: theme.spacing(0.5), minHeight: 34, minWidth: 0 }));

export const Handle = styled('span')({
  display: 'inline-flex',
  color: color.textSecondary,
  cursor: 'grab',
  touchAction: 'none',
  '&:active': { cursor: 'grabbing' },
});

/** The field's name for data managers: a click renames it. */
export const LabelButton = styled('button')(({ theme }) => ({
  ...theme.typography.subtitle2,
  display: 'inline-flex',
  alignItems: 'center',
  gap: theme.spacing(0.75),
  padding: theme.spacing(0.25, 0.5),
  border: 0,
  borderRadius: theme.spacing(0.5),
  background: 'none',
  color: color.ink,
  minWidth: 0,
  cursor: 'text',
  textAlign: 'left',
  '& > span': { textDecoration: `underline dashed ${color.dot}`, textUnderlineOffset: 4, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' },
  '& > svg': { flex: 'none', color: color.textSecondary },
  '&:hover': { backgroundColor: color.hover },
}));

export const Was = styled('span')(({ theme }) => ({ ...theme.typography.caption, minWidth: 0, color: color.textSecondary, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }));

export const CardActions = styled('div')(({ theme }) => ({ display: 'flex', flex: 'none', alignItems: 'center', gap: theme.spacing(0.25), marginLeft: 'auto' }));

/** In list, on or off: a small pill that is a toggle button. */
export const ListToggle = styled('button')(({ theme }) => ({
  ...theme.typography.caption,
  fontWeight: 500,
  minHeight: 26,
  padding: theme.spacing(0, 1.25),
  marginRight: theme.spacing(0.5),
  borderRadius: 999,
  border: `1px solid ${color.lineStrong}`,
  backgroundColor: 'transparent',
  color: color.textSecondary,
  cursor: 'pointer',
  whiteSpace: 'nowrap',
  '&[aria-pressed="true"]': { borderColor: color.primary, backgroundColor: color.primary, color: color.primaryText },
}));

/** A drawing of the field as it is in the form; it does nothing. */
export const Sample = styled('div', { shouldForwardProp: (prop) => prop !== 'kind' && prop !== 'compact' })<{ kind: 'line' | 'text' | 'rich' | 'picture' | 'switch'; compact?: boolean }>(({ theme, kind, compact }) => ({
  ...theme.typography.body2,
  display: 'flex',
  alignItems: kind === 'line' || kind === 'switch' ? 'center' : 'flex-start',
  justifyContent: kind === 'picture' ? 'center' : 'flex-start',
  // Inside a group, smaller, so a group of many fields stays a card and not a page.
  height: (compact ? { line: 32, text: 48, rich: 60, picture: 56, switch: 24 } : { line: 36, text: 64, rich: 84, picture: 88, switch: 24 })[kind],
  padding: kind === 'switch' ? 0 : theme.spacing(kind === 'line' ? 0 : 1, 1.25),
  boxSizing: 'border-box',
  border: kind === 'switch' || kind === 'picture' ? 0 : `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: kind === 'picture' ? color.selected : 'transparent',
  alignContent: 'center',
  color: color.textSecondary,
  flexWrap: 'wrap',
}));

export const Toolbar = styled('span')(({ theme }) => ({
  display: 'flex',
  gap: theme.spacing(1.25),
  width: '100%',
  margin: theme.spacing(-1, -1.25, 0),
  padding: theme.spacing(0.5, 1.25),
  borderBottom: `1px solid ${color.line}`,
  fontWeight: 600,
}));

export const SwitchShape = styled('span')({ width: 34, height: 20, borderRadius: 10, backgroundColor: color.lineStrong });

export const Note = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary }));

/** The field group a field comes from, and which entries that is for. */
export const GroupLine = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary, paddingLeft: theme.spacing(3.5) }));

/** The fields inside a group: a frame, as the form draws one. A repeater's row has a softer ground. */
export const InnerFrame = styled('div', { shouldForwardProp: (prop) => prop !== 'repeats' })<{ repeats: boolean }>(({ theme, repeats }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(1.25),
  border: `1px solid ${color.line}`,
  borderRadius: theme.spacing(0.75),
  backgroundColor: repeats ? color.subtle : 'transparent',
}));

export const Inner = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(0.5), minWidth: 0 }));

export const InnerLabel = styled('span')(({ theme }) => ({ ...theme.typography.body2, fontWeight: 500, color: color.ink }));

/** The name of a layout of flexible content, so it does not read as one of its fields. */
export const LayoutName = styled('span')(({ theme }) => ({ ...theme.typography.caption, fontWeight: 600, letterSpacing: '0.06em', textTransform: 'uppercase', color: color.textSecondary }));

/** One layout of flexible content, with its fields. */
export const Layout = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 1.25, 1.25),
  border: `1px dashed ${color.dashed}`,
  borderRadius: theme.spacing(0.75),
}));

/** The form's Add row button, drawn: it does nothing here. */
export const InnerAdd = styled('span')(({ theme }) => ({
  ...theme.typography.body2,
  alignSelf: 'flex-start',
  padding: theme.spacing(0.5, 1.25),
  border: `1px solid ${color.lineStrong}`,
  borderRadius: theme.spacing(0.75),
  color: color.textSecondary,
}));

export const Hidden = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(1), marginTop: theme.spacing(1) }));

export const HiddenList = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', gap: theme.spacing(1) }));

export const Details = styled('dl')(({ theme }) => ({
  ...theme.typography.body2,
  display: 'grid',
  gridTemplateColumns: 'auto minmax(0, 1fr)',
  gap: theme.spacing(0.75, 2),
  margin: 0,
  padding: theme.spacing(1.5, 2),
  maxWidth: 360,
  '& dt': { color: color.textSecondary },
  '& dd': { margin: 0 },
}));

export const Key = styled('code')({ fontFamily: font.code, fontSize: 12, wordBreak: 'break-all' });

export const LiveRegion = styled('div')({ position: 'absolute', width: 1, height: 1, overflow: 'hidden', clip: 'rect(0 0 0 0)', whiteSpace: 'nowrap' });
