import { styled } from '@mui/material/styles';
import { Fragment, type ReactNode } from 'react';
import { config } from '../api';
import { type SlotEntry, type SlotName, useRegisteredSlots } from '../extensions';
import type { StartData } from '../types';
import { useStartData } from './useStartData';

const SlotBox = styled('div', { shouldForwardProp: (prop) => prop !== 'isInline' })<{ isInline?: boolean }>(({ theme, isInline }) => ({
  display: 'flex',
  flexDirection: isInline ? 'row' : 'column',
  alignItems: isInline ? 'center' : undefined,
  gap: theme.spacing(1),
  ...theme.typography.body2,
  color: theme.vars.palette.text.secondary,
  '& a': { color: 'inherit' },
  '& img': { maxWidth: '100%', height: 'auto' },
  '& p': { margin: 0 },
  // Class names for slot HTML, so it follows light and dark mode without inline colours,
  // which wp_kses_post() partly removes anyway. See docs/SLOTS.md.
  '& .wpc-card': {
    display: 'flex',
    alignItems: 'center',
    gap: theme.spacing(1.5),
    padding: theme.spacing(1.5),
    border: `1px solid ${theme.vars.palette.divider}`,
    borderRadius: theme.shape.borderRadius,
    backgroundColor: theme.vars.palette.background.paper,
    color: theme.vars.palette.text.secondary,
    textDecoration: 'none',
  },
  '& a.wpc-card:hover': { borderColor: theme.vars.palette.text.secondary },
  '& .wpc-title': { display: 'block', color: theme.vars.palette.text.primary, fontWeight: 600 },
  '& .wpc-muted': { color: theme.vars.palette.text.secondary },
  '& .wpc-line': { width: '100%', height: 0, margin: 0, border: 0, borderTop: `1px solid ${theme.vars.palette.divider}` },
  '& .wpc-mark': {
    flexShrink: 0,
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
    width: 28,
    height: 28,
    borderRadius: 6,
    backgroundColor: theme.vars.palette.text.primary,
    color: theme.vars.palette.background.paper,
    fontWeight: 700,
    overflow: 'hidden',
    '& img': { width: '100%', height: '100%', objectFit: 'cover' },
  },
}));

/**
 * A place where a site or agency adds content: HTML from PHP (wpcollections_add_to_slot)
 * and components from JavaScript (wpCollections.registerSlot). Renders nothing when empty.
 */
export const Slot = ({
  name,
  start,
  wrap,
  collection,
  entry,
  isInline = false,
}: {
  name: SlotName;
  start: StartData;
  wrap?: (children: ReactNode) => ReactNode;
  collection?: string | null;
  entry?: SlotEntry;
  /** Pieces in a row, as in a toolbar. */
  isInline?: boolean;
}) => {
  const registered = useRegisteredSlots().filter((item) => item.slot === name);
  const html = config.slots?.[name] ?? [];
  if (html.length === 0 && registered.length === 0) {
    return null;
  }
  const pieces = [
    // HTML from PHP was cleaned on the server with wp_kses_post().
    ...html.map((piece, index) => ({ key: `html-${index}`, priority: 10, node: <div dangerouslySetInnerHTML={{ __html: piece }} /> })),
    ...registered.map((item, index) => {
      const Render = item.render;
      return {
        key: `js-${index}`,
        priority: item.priority ?? 10,
        node: <Render slot={name} siteName={start.siteName} person={start.person} canAdminister={start.canAdminister} collection={collection} entry={entry} />,
      };
    }),
  ].sort((first, second) => first.priority - second.priority);
  const content = (
    <SlotBox data-slot={name} isInline={isInline}>
      {pieces.map((piece) => (
        <Fragment key={piece.key}>{piece.node}</Fragment>
      ))}
    </SlotBox>
  );
  return <>{wrap ? wrap(content) : content}</>;
};

/** A slot inside a page, with the start data the shell hands to its pages. */
export const PageSlot = (props: Omit<Parameters<typeof Slot>[0], 'start'>) => <Slot {...props} start={useStartData()} />;

export const ListTopArea = styled('div')(({ theme }) => ({ marginBottom: theme.spacing(2) }));

/** The bottom of the sidebar, above the person: pushed down, and the person row right under it. */
export const SidebarBottomArea = styled('div')(({ theme }) => ({
  marginTop: 'auto',
  padding: theme.spacing(0, 1.25),
  '& + div': { marginTop: 0 },
}));

export const SidebarTopArea = styled('div')(({ theme }) => ({ padding: theme.spacing(0, 1.25) }));

export const HeaderArea = styled('div')(({ theme }) => ({
  padding: theme.spacing(1.25, 3.5),
  borderBottom: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('md')]: { paddingInline: theme.spacing(2) },
}));

export const FooterArea = styled('footer')(({ theme }) => ({
  marginTop: 'auto',
  padding: theme.spacing(2, 3.5),
  borderTop: `1px solid ${theme.vars.palette.divider}`,
  [theme.breakpoints.down('md')]: { paddingInline: theme.spacing(2) },
}));
