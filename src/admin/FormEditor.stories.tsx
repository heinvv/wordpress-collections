import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { expect, userEvent, within } from 'storybook/test';
import type { Place, SetupField } from './adminApi';
import { FormEditor } from './FormEditor';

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
  field('acf:origin', 'Origin', 'text', 'main', { custom: 'Country of origin' }),
  field('acf:care', 'Care', 'textarea', 'main', { inForm: false }),
  field('acf:story', 'Story', 'wysiwyg'),
  field('core:featured_image', 'Featured image', 'image', 'aside'),
  field('core:post_status', 'On the website', 'select', 'aside', { listable: false }),
];

const seoFields = [
  field('yoast:title', 'SEO title', 'text', 'seo', { source: 'Yoast SEO' }),
  field('yoast:metadesc', 'Meta description', 'textarea', 'seo', { source: 'Yoast SEO' }),
  field('yoast:canonical', 'Canonical URL', 'url', 'seo', { source: 'Yoast SEO', inForm: false }),
];

const entries = [
  { id: 1, title: 'Home' },
  { id: 2, title: 'About us' },
];

/** The fields each entry gets: here About us has no field group with Story and Care. */
const entryFields: Record<number, string[]> = {
  1: fields.map((each) => each.id),
  2: fields.map((each) => each.id).filter((id) => id !== 'acf:story' && id !== 'acf:care'),
};

/** The editor keeps its own fields here, as the Setup screen does. */
const Stateful = ({ hasAside, hasSeoTab = false, hasEntries = false }: { hasAside: boolean; hasSeoTab?: boolean; hasEntries?: boolean }) => {
  const start = hasAside ? [...fields, ...(hasSeoTab ? seoFields : [])] : fields.map((each) => ({ ...each, place: 'main' as const }));
  const [shown, setShown] = useState(start);
  const [entry, setEntry] = useState<{ id: number; title: string } | null>(null);
  return hasEntries ? (
    <FormEditor fields={shown} hasAside={hasAside} onChange={setShown} entries={entries} entry={entry} onEntry={setEntry} only={entry ? entryFields[entry.id] : null} />
  ) : (
    <FormEditor fields={shown} hasAside={hasAside} onChange={setShown} />
  );
};

const meta = {
  title: 'Admin/Form editor',
  component: Stateful,
  parameters: {
    docs: {
      description: {
        component:
          'Collections → Setup in wp-admin: the form of one collection as data managers see it. Fields are dragged by their handle or moved with the arrows, renamed by clicking their name and hidden with the eye. The columns of the list are in the strip above.',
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
  parameters: { docs: { description: { story: 'With an SEO plugin, its fields are a part of their own. They move among each other, but stay on their tab.' } } },
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Move SEO title up' }));
    await expect(within(canvas.getByRole('list', { name: 'SEO tab' })).getAllByRole('listitem')[0]).toHaveTextContent('SEO title'); // Still on its tab.
    await userEvent.click(canvas.getByRole('button', { name: 'Move SEO title down' }));
    await expect(canvas.getByText('SEO title: SEO tab, 2 of 3')).toBeInTheDocument();
  },
};

export const MovesIntoTheSideColumn: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Move Story down' }));
    await expect(within(canvas.getByRole('list', { name: 'Side column' })).getByRole('button', { name: 'Rename Story' })).toBeInTheDocument();
    await expect(canvas.getByText('Story: Side column, 1 of 3')).toBeInTheDocument();
  },
};

export const SkipsHiddenFields: Story = {
  parameters: { docs: { description: { story: 'A hidden field keeps its spot, but the arrows step past it: one click always moves the field you can see.' } } },
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Move Story up' }));
    const form = within(canvas.getByRole('list', { name: 'Form' })).getAllByRole('listitem');
    await expect(form[2]).toHaveTextContent('Story');
    await expect(form[3]).toHaveTextContent('Country of origin');
  },
};

export const HidesAndShows: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Hide Price from the form' }));
    await expect(canvas.queryByRole('button', { name: 'Rename Price' })).not.toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'Show Care in the form' }));
    await expect(canvas.getByRole('button', { name: 'Rename Care' })).toBeInTheDocument();
    await expect(canvas.queryByRole('button', { name: 'Hide Title from the form' })).not.toBeInTheDocument(); // The title always stays.
  },
};

export const Renames: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Rename Price' }));
    await userEvent.type(canvas.getByRole('textbox', { name: 'Label of Price for data managers' }), 'Price in euros{Enter}');
    await expect(canvas.getByRole('button', { name: 'Rename Price in euros' })).toBeInTheDocument();
    await expect(canvas.getByText('was Price')).toBeInTheDocument();
  },
};

export const ListColumns: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'In list: Story' }));
    await expect(canvas.getByRole('button', { name: 'In list: Story' })).toHaveAttribute('aria-pressed', 'true');
    await expect(canvas.getByTitle('Take Story out of the list')).toBeInTheDocument(); // Its chip in the strip.
    await userEvent.click(canvas.getByTitle('Take Price out of the list'));
    await expect(canvas.getByRole('button', { name: 'In list: Price' })).toHaveAttribute('aria-pressed', 'false');
  },
};

export const FormOfOneEntry: Story = {
  args: { hasEntries: true },
  parameters: { docs: { description: { story: 'Field groups can be for some entries only, such as one page. Picking an entry shows only the fields it gets; the order and labels stay the same for all.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('button', { name: 'Rename Story' })).toBeInTheDocument();
    await userEvent.click(canvas.getByRole('combobox', { name: 'Form of' }));
    await userEvent.click(within(document.body).getByRole('option', { name: 'About us' }));
    await expect(canvas.queryByRole('button', { name: 'Rename Story' })).not.toBeInTheDocument();
    await expect(canvas.queryByRole('button', { name: 'Show Care in the form' })).not.toBeInTheDocument(); // Hidden, and not on this page either.
    await userEvent.click(canvas.getByRole('button', { name: 'Move Price down' }));
    const form = within(canvas.getByRole('list', { name: 'Form' })).getAllByRole('listitem');
    await expect(form[2]).toHaveTextContent('Price'); // Past Country of origin, the next field this page has.
  },
};
