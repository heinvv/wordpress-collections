import type { Meta, StoryObj } from '@storybook/react-vite';
import { useState } from 'react';
import { expect, userEvent, within } from 'storybook/test';
import type { Place, SetupField } from './adminApi';
import { FormEditor } from './FormEditor';

const field = (id: string, label: string, type: string, place: Place = 'main', changes: Partial<SetupField> = {}): SetupField => ({
  width: '',
  section: '',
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
  group: id.startsWith('acf:') ? 'Product details' : '',
  where: '',
  ...changes,
});

const fields = [
  field('core:post_title', 'Title', 'text', 'main', { fixed: true, listable: false }),
  field('acf:price', 'Price', 'number', 'main', { inList: true }),
  field('acf:origin', 'Origin', 'text', 'main', { custom: 'Country of origin' }),
  field('acf:care', 'Care', 'textarea', 'main', { inForm: false, group: 'Home page', where: 'Page is Home' }),
  field('acf:story', 'Story', 'wysiwyg', 'main', { group: 'Home page', where: 'Page is Home' }),
  field('core:featured_image', 'Featured image', 'image', 'aside'),
  field('core:post_status', 'On the website', 'select', 'aside', { listable: false }),
];

const seoFields = [
  field('yoast:title', 'SEO title', 'text', 'seo', { source: 'Yoast SEO' }),
  field('yoast:metadesc', 'Meta description', 'textarea', 'seo', { source: 'Yoast SEO' }),
  field('yoast:canonical', 'Canonical URL', 'url', 'seo', { source: 'Yoast SEO', inForm: false }),
];

const nestedFields = [
  field('core:post_title', 'Title', 'text', 'main', { fixed: true, listable: false }),
  field('acf:address', 'Address', 'group', 'main', {
    listable: false,
    subFields: [
      { label: 'Street', type: 'text' },
      { label: 'City', type: 'text' },
      { label: 'Location', type: 'group', subFields: [{ label: 'Lat', type: 'number' }, { label: 'Lng', type: 'number' }] },
    ],
  }),
  field('acf:openings', 'Opening hours', 'repeater', 'main', {
    listable: false,
    subFields: [
      { label: 'Day', type: 'select' },
      { label: 'Hours', type: 'text' },
    ],
  }),
  field('acf:sections', 'Sections', 'flexible content', 'main', {
    listable: false,
    group: 'Home page',
    where: 'Page is Home',
    layouts: [
      { label: 'Text', subFields: [{ label: 'Heading', type: 'text' }, { label: 'Body', type: 'wysiwyg' }] },
      { label: 'Photo', subFields: [{ label: 'Image', type: 'image' }] },
    ],
  }),
];

const entries = [
  { id: 1, title: 'Home' },
  { id: 2, title: 'About us' },
];

const isInAboutUsGroups = (id: string) => id !== 'acf:story' && id !== 'acf:care';

const entryFields: Record<number, string[]> = {
  1: fields.map((each) => each.id),
  2: fields.map((each) => each.id).filter(isInAboutUsGroups),
};

const Stateful = ({
  hasAside,
  hasSeoTab = false,
  hasEntries = false,
  nested = false,
  oneFieldGroup = false,
}: {
  hasAside: boolean;
  hasSeoTab?: boolean;
  hasEntries?: boolean;
  nested?: boolean;
  oneFieldGroup?: boolean;
}) => {
  const inTheirGroups = nested ? nestedFields : hasAside ? [...fields, ...(hasSeoTab ? seoFields : [])] : fields.map((each) => ({ ...each, place: 'main' as const }));
  const start = oneFieldGroup ? inTheirGroups.map((each) => ({ ...each, group: '', where: '' })) : inTheirGroups;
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
          'Collections → Setup in wp-admin: the form of one collection as it shows in Collections. Fields are dragged by their handle or moved with the arrows, renamed by clicking their name and hidden with the eye. The columns of the list are in the strip above.',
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
    const firstFieldStillOnTheSeoTab = within(canvas.getByRole('list', { name: 'SEO tab' })).getAllByRole('listitem')[0];
    await expect(firstFieldStillOnTheSeoTab).toHaveTextContent('SEO title');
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
  args: { hasAside: true, oneFieldGroup: true },
  parameters: { docs: { description: { story: 'A hidden field keeps its spot, but the arrows step past it: one click always moves the field you can see.' } } },
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Move Story up' }));
    const form = within(canvas.getByRole('group', { name: 'Form' })).getAllByRole('listitem');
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
    const hideTitleButton = canvas.queryByRole('button', { name: 'Hide Title from the form' });
    await expect(hideTitleButton).not.toBeInTheDocument();
  },
};

export const Renames: Story = {
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Rename Price' }));
    await userEvent.type(canvas.getByRole('textbox', { name: 'Label of Price in Collections' }), 'Price in euros{Enter}');
    await expect(canvas.getByRole('button', { name: 'Rename Price in euros' })).toBeInTheDocument();
    await expect(canvas.getByText('was Price')).toBeInTheDocument();
  },
};

export const ListColumns: Story = {
  parameters: { docs: { description: { story: 'The list has a tab of its own: the columns as they show in Collections, and a chip per field to turn its column on and off.' } } },
  play: async ({ canvas }) => {
    await userEvent.click(canvas.getByRole('tab', { name: 'List' }));
    const chips = within(canvas.getByRole('group', { name: 'Columns' }));
    await userEvent.click(chips.getByRole('button', { name: 'Story' }));
    await expect(chips.getByRole('button', { name: 'Story' })).toHaveAttribute('aria-pressed', 'true');
    const columnOfStoryInTheListPreview = canvas.getByRole('button', { name: 'Take Story out of the list' });
    await expect(columnOfStoryInTheListPreview).toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'Take Price out of the list' }));
    await expect(chips.getByRole('button', { name: 'Price' })).toHaveAttribute('aria-pressed', 'false');
  },
};

export const FormOfOneEntry: Story = {
  args: { hasEntries: true },
  parameters: { docs: { description: { story: 'Field groups can be for some entries only, such as one page. One entry has a search to find an entry; it then shows only the fields that entry gets. The order and labels stay the same for all.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByRole('button', { name: 'Rename Story' })).toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'One entry' }));
    await userEvent.type(canvas.getByRole('combobox', { name: 'Entry to see the form of' }), 'abo');
    await userEvent.click(await within(document.body).findByRole('option', { name: 'About us' }));
    await expect(canvas.queryByRole('button', { name: 'Rename Story' })).not.toBeInTheDocument();
    const showCareButton = canvas.queryByRole('button', { name: 'Show Care in the form' });
    await expect(showCareButton).not.toBeInTheDocument();
    await userEvent.click(canvas.getByRole('button', { name: 'Move Price down' }));
    const form = within(canvas.getByRole('group', { name: 'Form' })).getAllByRole('listitem');
    const placePastCountryOfOrigin = form[2];
    await expect(placePastCountryOfOrigin).toHaveTextContent('Price');
  },
};

export const FieldGroups: Story = {
  parameters: { docs: { description: { story: 'With more than one field group, each field says which it comes from, and which entries that group is for.' } } },
  play: async ({ canvas }) => {
    const story = canvas.getAllByRole('listitem').find((item) => item.textContent?.includes('Story'));
    await expect(story).toHaveTextContent('Home page, only where Page is Home');
    const price = canvas.getAllByRole('listitem').find((item) => item.textContent?.includes('Price'));
    await expect(price).toHaveTextContent('Product details');
  },
};

export const FieldsInside: Story = {
  args: { nested: true },
  parameters: { docs: { description: { story: 'A group, repeater or flexible content field shows the fields inside it, as the form does: a group as a frame, a repeater as a row with an Add row button, flexible content with each of its layouts.' } } },
  play: async ({ canvas }) => {
    const inside = canvas.getByRole('group', { name: 'Fields inside Address' });
    await expect(inside).toHaveTextContent('Street');
    await expect(canvas.getByRole('group', { name: 'Fields inside Location' })).toHaveTextContent('Lat');
    await expect(canvas.getByRole('group', { name: 'Fields inside Opening hours' })).toHaveTextContent('Add row');
    await expect(canvas.getByRole('group', { name: 'Fields inside Sections' })).toHaveTextContent('Photo');
  },
};
