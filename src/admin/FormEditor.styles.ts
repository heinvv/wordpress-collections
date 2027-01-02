import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

export const Editor = styled('div')(({ theme }) => ({
  margin: theme.spacing(0, -3, -3),
  borderTop: `1px solid ${color.line}`,
  backgroundColor: color.subtle,
  borderRadius: `0 0 ${radius.panel} ${radius.panel}`,
  [theme.breakpoints.down('md')]: { margin: theme.spacing(0, -2, -2) },
}));

export const ListStrip = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1.5, 3),
  borderBottom: `1px solid ${color.line}`,
  [theme.breakpoints.down('md')]: { padding: theme.spacing(1.5, 2) },
}));

export const EntryBar = styled(ListStrip)(({ theme }) => ({ gap: theme.spacing(2), backgroundColor: color.background, '& > span': { flex: '1 1 260px', maxWidth: 560 } }));

export const StripName = styled('span')(({ theme }) => ({ ...theme.typography.subtitle2, marginRight: theme.spacing(1) }));

export const StripHint = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary }));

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

export const CardTop = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.5), minHeight: 34, minWidth: 0 }));

export const Handle = styled('span')({
  display: 'inline-flex',
  color: color.textSecondary,
  cursor: 'grab',
  touchAction: 'none',
  '&:active': { cursor: 'grabbing' },
});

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
  display: 'inline-flex',
  alignItems: 'center',
  gap: theme.spacing(0.5),
  '&[aria-pressed="true"]': { borderColor: color.primary, backgroundColor: color.primary, color: color.primaryText },
}));

export const Note = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary }));

export const GroupLine = styled('span')(({ theme }) => ({ ...theme.typography.caption, color: color.textSecondary, paddingLeft: theme.spacing(3.5) }));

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

export const LayoutName = styled('span')(({ theme }) => ({ ...theme.typography.caption, fontWeight: 600, letterSpacing: '0.06em', textTransform: 'uppercase', color: color.textSecondary }));

export const Layout = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  padding: theme.spacing(1, 1.25, 1.25),
  border: `1px dashed ${color.dashed}`,
  borderRadius: theme.spacing(0.75),
}));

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

export const Key = styled('code')(({ theme }) => ({ ...theme.typography.code, wordBreak: 'break-all' }));

export const LiveRegion = styled('div')({ position: 'absolute', width: 1, height: 1, overflow: 'hidden', clip: 'rect(0 0 0 0)', whiteSpace: 'nowrap' });

export const EntryPills = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(1) }));

export const EntryFrame = styled('section')(({ theme }) => ({
  margin: theme.spacing(3, 3, 0),
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.panel,
  overflow: 'hidden',
  backgroundColor: color.background,
  [theme.breakpoints.down('md')]: { margin: theme.spacing(2, 2, 0) },
}));

export const EntryFrameTop = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1.25, 2),
  borderBottom: `1px solid ${color.line}`,
  '& > span:last-of-type': { marginLeft: 'auto', color: color.textSecondary },
}));

export const Crumb = styled('span')({ color: color.textSecondary });

export const NotOnThisEntry = styled('p')(({ theme }) => ({ ...theme.typography.body2, margin: theme.spacing(1.5, 3, 0), color: color.textSecondary }));

export const ListPreview = styled('section')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1.25),
  padding: theme.spacing(2, 3),
  [theme.breakpoints.down('md')]: { padding: theme.spacing(2) },
}));

export const ListPreviewTop = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.5, 1.5), '& > button': { marginLeft: 'auto' } }));

export const PreviewFrame = styled('div')({ overflowX: 'auto', border: `1px solid ${color.line}`, borderRadius: radius.item, backgroundColor: color.background });

export const PreviewTable = styled('table')(({ theme }) => ({
  ...theme.typography.body2,
  width: '100%',
  borderCollapse: 'collapse',
  '& th, & td': { padding: theme.spacing(1, 1.75), textAlign: 'left', whiteSpace: 'nowrap', maxWidth: 260, overflow: 'hidden', textOverflow: 'ellipsis' },
  '& thead th': { fontWeight: 500, color: color.textSecondary, backgroundColor: color.selected },
  '& tbody tr': { borderTop: `1px solid ${color.line}` },
  '& tbody th': { fontWeight: 500 },
}));

export const ColumnHead = styled('span')(({ theme }) => ({ display: 'inline-flex', alignItems: 'center', gap: theme.spacing(0.25) }));

export const EmptyValue = styled('span')({ color: color.textSecondary });

export const Row = styled('div')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  padding: theme.spacing(1),
  border: `1.5px dashed ${color.lineStrong}`,
  borderRadius: theme.spacing(1.25),
}));

export const RowName = styled('span')(({ theme }) => ({ ...theme.typography.caption, fontWeight: 600, color: color.textSecondary }));

export const RowColumns = styled('div', { shouldForwardProp: (prop) => prop !== 'columns' })<{ columns: number }>(({ theme, columns }) => ({
  display: 'grid',
  gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
  alignItems: 'start',
  gap: theme.spacing(1),
}));

export const Slot = styled('div')(({ theme }) => ({
  ...theme.typography.caption,
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  minHeight: 64,
  border: `1px dashed ${color.lineStrong}`,
  borderRadius: theme.spacing(1),
  color: color.textSecondary,
}));

export const SectionHeading = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  paddingTop: theme.spacing(1.5),
  borderBottom: `1px solid ${color.line}`,
  paddingBottom: theme.spacing(0.5),
}));

export const SectionHeadingButton = styled('button')(({ theme }) => ({
  ...theme.typography.subtitle1,
  fontWeight: 600,
  display: 'inline-flex',
  alignItems: 'center',
  gap: theme.spacing(0.75),
  padding: theme.spacing(0.25, 0.5),
  border: 0,
  borderRadius: theme.spacing(0.5),
  background: 'none',
  color: color.ink,
  cursor: 'text',
  textAlign: 'left',
  '& > svg': { flex: 'none', color: color.textSecondary },
  '&:hover': { backgroundColor: color.hover },
}));

export const SectionWithoutHeading = styled('div')(({ theme }) => ({
  ...theme.typography.caption,
  paddingTop: theme.spacing(1.5),
  paddingBottom: theme.spacing(0.5),
  borderBottom: `1px dashed ${color.line}`,
  color: color.textSecondary,
}));

export const ViewTabs = styled('div')(({ theme }) => ({ padding: theme.spacing(0, 3), borderBottom: `1px solid ${color.line}`, [theme.breakpoints.down('md')]: { padding: theme.spacing(0, 2) } }));

export const FormPanel = styled('div')({ minWidth: 0 });

export const ColumnChoices = styled('div')(({ theme }) => ({ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: theme.spacing(0.75) }));
