import AddIcon from '@mui/icons-material/Add';
import FilterListIcon from '@mui/icons-material/FilterList';
import { Box, Button, TextField, Typography } from '@mui/material';
import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import { color, radius } from './tokens';

/**
 * A comparison, kept so the choice can be checked again: the page title as it was (24/600)
 * next to the lighter, larger one the app uses now (28/500). Body text stays at 14 px.
 */
const options = [
  { name: 'Before: 24 px, weight 600', style: { fontSize: 24, fontWeight: 600, letterSpacing: '-0.02em' } },
  { name: 'Now: 30 px, weight 500', style: { fontSize: 30, fontWeight: 500, letterSpacing: '-0.02em' } },
];

const frame = { border: `1px solid ${color.line}`, borderRadius: radius.panel, padding: '24px 32px', backgroundColor: color.background, display: 'flex', flexDirection: 'column', gap: 3 } as const;

const CollectionHeader = ({ title }: { title: React.CSSProperties }) => (
  <Box sx={frame}>
    <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5 }}>
      <Typography variant="h1" sx={{ ...title, flex: 1 }}>
        Products
      </Typography>
      <TextField size="small" placeholder="Search products" slotProps={{ htmlInput: { 'aria-label': 'Search products' } }} sx={{ width: 220 }} />
      <Button startIcon={<FilterListIcon />}>Filter</Button>
      <Button startIcon={<AddIcon />}>Add product</Button>
    </Box>
    <Box sx={{ display: 'grid', gridTemplateColumns: '2fr 1fr 1fr', borderTop: `1px solid ${color.line}`, '& > *': { padding: '8px 0', borderBottom: `1px solid ${color.line}` } }}>
      {['Name', 'SKU', 'Price', 'Stoneware mug', 'MUG-STONE', '$ 22', 'Glass mug', 'MUG-GLASS', '$ 9.95'].map((text, index) => (
        <Typography key={index} variant={index < 3 ? 'caption' : 'body1'} color={index < 3 ? 'text.secondary' : undefined}>
          {text}
        </Typography>
      ))}
    </Box>
  </Box>
);

const EntryHeader = ({ title, id }: { title: React.CSSProperties; id: string }) => (
  <Box sx={{ ...frame, maxWidth: 720 }}>
    <Typography variant="h1" sx={title}>
      Stoneware mug
    </Typography>
    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
      <Typography variant="subtitle2" component="label" htmlFor={id}>
        Title
      </Typography>
      <TextField id={id} size="small" defaultValue="Stoneware mug" />
    </Box>
    <Typography variant="body1" color="text.secondary">
      Body text stays at 14 px, so the title is the only thing that changes.
    </Typography>
  </Box>
);

const Comparison = () => (
  <Box sx={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 4, padding: 2 }}>
    {options.map((option) => (
      <Box key={option.name} sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
        <Typography variant="code" color="text.secondary">
          {option.name}
        </Typography>
        <CollectionHeader title={option.style} />
        <EntryHeader title={option.style} id={`title-${option.style.fontSize}`} />
      </Box>
    ))}
  </Box>
);

const meta = {
  title: 'Design/Page titles',
  component: Comparison,
  parameters: {
    layout: 'fullscreen',
    docs: { description: { component: 'The page title before and after the change to a lighter, larger title. Switch modes with the Mode menu in the toolbar.' } },
  },
} satisfies Meta<typeof Comparison>;

export default meta;
type Story = StoryObj<typeof meta>;

export const BeforeAndAfter: Story = {
  play: async ({ canvas }) => {
    await expect(canvas.getAllByRole('heading', { name: 'Products' })).toHaveLength(2);
    await expect(canvas.getAllByRole('heading', { name: 'Stoneware mug' })).toHaveLength(2);
  },
};
