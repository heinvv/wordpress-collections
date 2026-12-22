import { styled } from '@mui/material/styles';
import { color, radius } from '../design/tokens';

/** What fills the page, or the picture half of the split layout: a colour or a picture. */
export interface Fill {
  backgroundColor: string;
  backgroundImage?: string;
}

const covering = (fill: Fill) => ({ ...fill, backgroundSize: 'cover', backgroundPosition: 'center' });

export const Page = styled('div', { shouldForwardProp: (prop) => !['fill', 'isSplit', 'family'].includes(prop as string) })<{ fill: Fill; isSplit: boolean; family: string }>(({ theme, fill, isSplit, family }) => ({
  minHeight: '100vh',
  display: 'grid',
  fontFamily: family,
  color: color.ink,
  // MUI sets the theme's font on each text and control: here they take the page's.
  '& *': { fontFamily: 'inherit' },
  ...(isSplit
    ? { gridTemplateColumns: '1fr minmax(360px, 520px)', backgroundColor: color.background, [theme.breakpoints.down('md')]: { gridTemplateColumns: '1fr' } }
    : { placeItems: 'center', padding: theme.spacing(3), ...covering(fill) }),
}));

export const Picture = styled('div', { shouldForwardProp: (prop) => prop !== 'fill' })<{ fill: Fill }>(({ theme, fill }) => ({
  ...covering(fill),
  [theme.breakpoints.down('md')]: { display: 'none' },
}));

export const Panel = styled('main', { shouldForwardProp: (prop) => prop !== 'isSplit' })<{ isSplit: boolean }>(({ theme, isSplit }) => ({
  width: '100%',
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(2.5),
  backgroundColor: color.background,
  ...(isSplit
    ? { justifyContent: 'center', padding: theme.spacing(6, 7), [theme.breakpoints.down('sm')]: { padding: theme.spacing(4, 3) } }
    : { maxWidth: 420, padding: theme.spacing(5), border: `1px solid ${color.line}`, borderRadius: radius.dialog, [theme.breakpoints.down('sm')]: { padding: theme.spacing(3) } }),
}));

export const Brand = styled('a')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1.25),
  color: 'inherit',
  textDecoration: 'none',
  fontWeight: 600,
  '& img, & > span:first-of-type': { width: 32, height: 32, borderRadius: radius.item, objectFit: 'contain' },
  '& > span:first-of-type': { display: 'grid', placeItems: 'center', backgroundColor: color.primary, color: color.primaryText },
  '& img[data-mode="dark"]': { display: 'none' },
  [theme.getColorSchemeSelector('dark')]: { '& img[data-mode="light"]': { display: 'none' }, '& img[data-mode="dark"]': { display: 'block' } },
}));

export const Heading = styled('h1', { shouldForwardProp: (prop) => prop !== 'size' })<{ size: number }>(({ theme, size }) => ({
  ...theme.typography.h1,
  margin: 0,
  fontSize: size,
}));

export const Form = styled('form')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(2) }));

export const Between = styled('div')({ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8 });

export const Titles = styled('div')(({ theme }) => ({ display: 'flex', flexDirection: 'column', gap: theme.spacing(1) }));
