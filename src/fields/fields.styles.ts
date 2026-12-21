import { styled } from '@mui/material/styles';
import { color, radius, shadow } from '../design/tokens';

/** Fields side by side as space allows; a field with data-width="full" takes a whole row. */
export const FieldGrid = styled('div')(({ theme }) => ({
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fit, minmax(min(200px, 100%), 1fr))',
  alignItems: 'start',
  gap: theme.spacing(3),
  '& > [data-width="full"]': { gridColumn: '1 / -1' },
}));

/**
 * The main form: six columns, so fields can be a third, a half or the full width.
 * Small fields are a third. On a narrow form they grow to a half, and then to the full width.
 */
export const FormGrid = styled('div')(({ theme }) => ({
  containerType: 'inline-size',
  '& > div': {
    display: 'grid',
    gridTemplateColumns: 'repeat(6, minmax(0, 1fr))',
    alignItems: 'start',
    gap: theme.spacing(3),
  },
  '& > div > *': { gridColumn: 'span 2' },
  '& > div > [data-width="half"]': { gridColumn: 'span 3' },
  '& > div > [data-width="full"]': { gridColumn: '1 / -1' },
  '@container (max-width: 640px)': { '& > div > [data-width="small"], & > div > [data-width="third"]': { gridColumn: 'span 3' } },
  '@container (max-width: 420px)': { '& > div > *': { gridColumn: '1 / -1' } },
}));

export const FieldBox = styled('div')(({ theme }) => ({
  minWidth: 0,
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(1),
  '&[data-current]': { outline: `2px solid ${color.waiting}`, outlineOffset: 10, borderRadius: radius.item },
}));

export const MarkedLabel = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'baseline', gap: theme.spacing(1), minWidth: 0 }));

/** The amber square of a waiting change, as in the bar at the top. */
export const ChangedMark = styled('span')({ width: 7, height: 7, flex: 'none', alignSelf: 'center', borderRadius: 2, backgroundColor: color.waiting });

export const WebsiteBar = styled('div')(({ theme }) => ({
  ...theme.typography.body2,
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1, 1.5),
  padding: theme.spacing(1, 1.5),
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.waiting.background,
  color: theme.vars.palette.waiting.text,
  '& > p': { flex: '1 1 120px', minWidth: 0, margin: 0, overflowWrap: 'anywhere', whiteSpace: 'pre-line', display: '-webkit-box', WebkitBoxOrient: 'vertical', WebkitLineClamp: 6, overflow: 'hidden' },
  '& strong': { fontWeight: 600 },
  '& button': { flex: 'none', color: 'inherit', borderColor: 'currentColor' },
}));

export const WebsiteImages = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  gap: theme.spacing(0.5),
  '& > img': { width: 40, height: 40, objectFit: 'cover', borderRadius: radius.item, display: 'block' },
}));

export const LabelRow = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'baseline', justifyContent: 'space-between', gap: theme.spacing(1.5), minWidth: 0, '& > span:last-child': { overflow: 'hidden', textOverflow: 'ellipsis' } }));

export const Rows = styled('div')(({ theme }) => ({
  border: `1px solid ${color.lineStrong}`,
  borderRadius: radius.control,
  overflow: 'hidden',
  backgroundColor: theme.vars.palette.surface.subtle,
}));

export const InlineRow = styled('div')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  padding: theme.spacing(1),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('sm')]: { flexWrap: 'wrap' },
}));

export const InlineCell = styled('div')(({ theme }) => ({ flex: '1 1 0', minWidth: 0, [theme.breakpoints.down('sm')]: { flexBasis: '100%' } }));

export const BlockRow = styled('div')(({ theme }) => ({ borderBottom: `1px solid ${theme.vars.palette.divider}`, backgroundColor: theme.vars.palette.background.paper }));

export const BlockTop = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'center', gap: theme.spacing(0.5), padding: theme.spacing(1, 1) }));

export const BlockTitle = styled('button')(({ theme }) => ({
  flex: 1,
  minWidth: 0,
  minHeight: 36,
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  border: 0,
  borderRadius: radius.item,
  background: 'none',
  color: 'inherit',
  font: 'inherit',
  textAlign: 'left',
  cursor: 'pointer',
  '& > span:last-child': { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' },
}));

export const BlockBody = styled('div')(({ theme }) => ({ padding: theme.spacing(1, 2, 3) }));

export const RowTools = styled('div')({ display: 'flex', flex: 'none' });

export const AddRow = styled('div')(({ theme }) => ({ padding: theme.spacing(1), display: 'flex', justifyContent: 'center' }));

export const GroupBox = styled('div')(({ theme }) => ({ padding: theme.spacing(2), border: `1px solid ${color.lineStrong}`, borderRadius: radius.control }));

export const PhotoGrid = styled('div')({ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(min(150px, 46%), 1fr))', gap: 12 });

export const SingleImage = styled('div')({ width: '100%', maxWidth: 260 });

export const Photo = styled('div')(({ theme }) => ({
  position: 'relative',
  aspectRatio: '3 / 2',
  borderRadius: radius.control,
  overflow: 'hidden',
  backgroundColor: theme.vars.palette.surface.selected,
  '& > img': { width: '100%', height: '100%', objectFit: 'cover', display: 'block' },
}));

export const PhotoTools = styled('div')(({ theme }) => ({
  position: 'absolute',
  right: 6,
  bottom: 6,
  display: 'flex',
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.background.paper,
  boxShadow: shadow.floating,
}));

export const AddPhoto = styled('button')(({ theme }) => ({
  ...theme.typography.body2,
  width: '100%',
  aspectRatio: '3 / 2',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: theme.spacing(1),
  border: `1px dashed ${color.dashed}`,
  borderRadius: radius.control,
  backgroundColor: theme.vars.palette.surface.subtle,
  color: 'inherit',
  cursor: 'pointer',
  '&:hover': { backgroundColor: theme.vars.palette.surface.sidebar },
}));

export const FileRow = styled('div')(({ theme }) => ({ display: 'flex', alignItems: 'center', gap: theme.spacing(1), minHeight: 40, padding: theme.spacing(0.5, 0.5, 0.5, 1.5), border: `1px solid ${color.lineStrong}`, borderRadius: radius.control, '& > a': { flex: 1, minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }));

export const ReadOnly = styled('div')(({ theme }) => ({ ...theme.typography.body2, padding: theme.spacing(1.5, 1.5), borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar, color: color.textSecondary }));

export const ColorRow = styled('div')(({ theme }) => ({ display: 'flex', gap: theme.spacing(1), '& input[type="color"]': { width: 44, height: 40, flex: 'none', padding: 4, border: `1px solid ${color.lineStrong}`, borderRadius: radius.control, background: color.background, cursor: 'pointer' } }));

export const EditorFrame = styled('div')({
  width: '100%',
  '& .mce-tinymce': { boxSizing: 'border-box', borderRadius: radius.control, overflow: 'hidden', border: `1px solid ${color.lineStrong} !important`, boxShadow: 'none !important' },
  '& .mce-top-part::before': { boxShadow: 'none !important' },
  '& .mce-toolbar-grp': { background: `${color.subtle} !important`, borderBottom: `1px solid ${color.line} !important`, padding: '3px !important' },
  '& .mce-statusbar': { borderTop: '0 !important' },
  '& .mce-panel:not(.mce-toolbar-grp)': { backgroundColor: `${color.background} !important` },
  '& .mce-ico, & .mce-btn button, & .mce-txt': { color: `${color.textSecondary} !important` },
  '& .mce-btn:hover, & .mce-btn.mce-active': { backgroundColor: `${color.hover} !important`, borderColor: 'transparent !important', boxShadow: 'none !important' },
  '& .mce-listbox': { backgroundColor: `${color.background} !important`, borderColor: `${color.lineStrong} !important`, boxShadow: 'none !important' },
  '& .mce-caret': { borderTopColor: `${color.textSecondary} !important` },
  '& textarea': { width: '100%', minHeight: 200, boxSizing: 'border-box' },
});
