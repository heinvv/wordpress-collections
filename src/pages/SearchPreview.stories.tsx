import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import { SearchPreview } from './SearchPreview';

const data = {
  descriptionField: 'yoast:metadesc',
  titleTemplate: '%%title%% %%page%% %%sep%% %%sitename%%',
  descriptionTemplate: '',
  words: { sep: '-', sitename: 'Studio Example', sitedesc: '' },
  url: 'https://studio.example/about/',
};

const meta = {
  title: 'Pages/Search preview',
  component: SearchPreview,
  parameters: {
    docs: { description: { component: 'The top of the SEO tab: a search result as Google shows it, with how long the title and description are.' } },
  },
  args: { data, title: '', description: '', entryTitle: 'About us', excerpt: '' },
} satisfies Meta<typeof SearchPreview>;

export default meta;
type Story = StoryObj<typeof meta>;

export const FromTheTemplate: Story = {
  parameters: { docs: { description: { story: 'Empty SEO fields: the title comes from Yoast’s template for the collection.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByText('About us - Studio Example')).toBeInTheDocument();
    await expect(canvas.getByText('studio.example › about')).toBeInTheDocument();
  },
};

export const FromRankMath: Story = {
  args: { data: { ...data, wordFormat: '%word%', titleTemplate: '%title% %sep% %sitename%', descriptionTemplate: '%excerpt%' }, excerpt: 'Who we are.' },
  parameters: { docs: { description: { story: 'Rank Math writes the words of its templates with one % on each side.' } } },
  play: async ({ canvas }) => {
    await expect(canvas.getByText('About us - Studio Example')).toBeInTheDocument();
    await expect(canvas.getByText('Who we are.')).toBeInTheDocument();
  },
};

export const TooLong: Story = {
  args: {
    title: 'A very long title for a page that says far more than a search engine will ever show to anyone',
    description: 'Who we are, what we make, where we work and why. '.repeat(4),
  },
  play: async ({ canvas }) => expect(canvas.getByText(/^Title: \d+ of about 60 characters$/)).toBeInTheDocument(),
};
