import { color } from '../design/tokens';

const sidebarTextMixedWith = (share: number, other: string) => `color-mix(in srgb, ${color.sidebarText} ${share}%, ${other})`;

export const ownMenuColours = {
  '&[data-colours="own"]': {
    '--wpc-ink': color.sidebarText,
    '--wpc-ink-hover': color.sidebarText,
    '--wpc-ink-soft': sidebarTextMixedWith(90, color.sidebar),
    '--wpc-text-secondary': sidebarTextMixedWith(72, color.sidebar),
    '--wpc-hover': sidebarTextMixedWith(8, color.sidebar),
    '--wpc-selected': color.sidebarSelected,
    '--wpc-background': sidebarTextMixedWith(6, color.sidebar),
    '--wpc-subtle': sidebarTextMixedWith(4, color.sidebar),
    '--wpc-line': sidebarTextMixedWith(16, 'transparent'),
    '--mui-palette-text-primary': 'var(--wpc-ink)',
    '--mui-palette-text-secondary': 'var(--wpc-text-secondary)',
    '--mui-palette-divider': 'var(--wpc-line)',
    '--mui-palette-surface-selected': 'var(--wpc-selected)',
    '--mui-palette-background-paper': 'var(--wpc-background)',
    '--mui-palette-background-default': 'var(--wpc-background)',
    color: 'var(--wpc-ink)',
  },
};
