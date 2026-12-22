import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { expect, userEvent, within } from 'storybook/test';
import type { Place, SetupField } from './adminApi';
import { FieldTable } from './FieldTable';

const field = (id: string, label: string, type: string, place: Place = 'main', changes: Partial<SetupField> = {}): SetupField => ({
  id,
  label,
  custom: '',
  name: id.split(':')[1],
  source: id.startsWith('core:') ? 'WordPress' : 'ACF',
  type,
  readOnly: false,
  inForm: true,
  inList: false,
  listable: type !== 'image',
  place,
  fixed: false,
  ...changes,
});

const fields = [
  field('core:post_title', 'Title', 'text', 'main', { fixed: true, listable: false }),
  field('acf:price', 'Price', 'number', 'main', { inList: true }),
  field('acf:origin', 'Origin', 'text'),
  field('core:featured_image', 'Featured image', 'image', 'aside'),
  field('core:post_status', 'On the website', 'select', 'aside', { listable: false }),
];

const seoFields = [
  field('yoast:title', 'SEO title', 'text', 'seo', { source: 'Yoast SEO' }),
  field('yoast:metadesc', 'Meta description', 'textarea', 'seo', { source: 'Yoast SEO' }),
  field('yoast:canonical', 'Canonical URL', 'url', 'seo', { source: 'Yoast SEO', inForm: false }),
];

/** The table keeps its own fields here, as the Setup screen does. */
const Stateful = ({ hasAside, hasSeoTab = false }: { hasAside: boolean; hasSeoTab?: boolean }) => {
  const start = hasAside ? [...fields, ...(hasSeoTab ? seoFields : [])] : fields.map((each) => ({ ...each, place: 'main' as const }));
  const [shown, setShown] = useState(start);
  return <FieldTable fields={shown} hasAside={hasAside} onChange={setShown} />;
};

const meta = {
  title: 'Admin/Field table',
  component: Stateful,
  parameters: {
    docs: {
      description: {
        component:
          'Collections → Setup in wp-admin: the fields of one collection in the order of the form. Rows are dragged by their handle, or moved with the arrows; past the end of the form a field goes into the side column.',
      },
    },
  },
  args: { hasAside: true },
} satisfies Meta<typeof Stateful>;

export default meta;
type Story = StoryObj<typeof meta>;

export const WithSideColumn: Story = {};

export const SingleEntry: Story = { args: { hasAside: false } };

export const WithSeoTab: Story = {
  args: { hasSeoTab: true },
  parameters: { docs: { description: { story: 'With an SEO plugin, its fields are a group of their own. They move among each other, but stay on their tab.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('rowheader', { name: 'SEO tab' })).toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'Move SEO title up' }));
    await expect(canvas.getAllByRole('rowgroup')[3]).toHaveTextContent('SEO title'); // Still on its tab, not in the side column.
    await userEvent.click(canvas.getByRole('button', { name: 'Move Meta description down' }));
    await expect(canvas.getByText('Meta description: SEO tab, 3 of 3')).toBeInTheDocument();
  },
};

export const MovesIntoTheSideColumn: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Move Origin down' }));
    const sideColumn = canvas.getAllByRole('rowgroup')[2];
    await expect(within(sideColumn).getByRole('rowheader', { name: 'Origin' })).toBeInTheDocument();
    await expect(canvas.getByText('Origin: Side column, 1 of 3')).toBeInTheDocument();
  },
};
