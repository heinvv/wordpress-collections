import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, waitFor } from 'storybook/test';
import { config } from '../api';
import type { StartData } from '../types';
import { Slot } from './Slot';

// What wpcollections_add_to_slot() hands the app: the dev site's agency card and footer line,
// written with the slot class names instead of inline colours (docs/SLOTS.md).
config.slots = {
  'sidebar.bottom': [
    '<a class="wpc-card" href="https://studio.example"><span class="wpc-mark">S</span><span><strong class="wpc-title">Studio Example</strong>Website by our team</span></a>',
    '<hr class="wpc-line">',
    '<p class="wpc-muted">Questions? Mail <a href="mailto:support@studio.example">support@studio.example</a>.</p>',
  ],
};

const start = { siteName: 'Collections Dev', person: { name: 'Ann', email: 'ann@example.test' }, canAdminister: false } as StartData;

const meta = {
  title: 'Layout/Slot',
  component: Slot,
  args: { name: 'sidebar.bottom', start },
  decorators: [
    (Story) => (
      <div style={{ width: 216 }}>
        <Story />
      </div>
    ),
  ],
  parameters: {
    docs: {
      description: {
        component:
          'Content a site or agency adds to the app. HTML with the classes `wpc-card`, `wpc-mark`, `wpc-title`, `wpc-muted` and `wpc-line` takes its colours from the theme, so it works in light and dark mode. Switch Mode in the toolbar to compare.',
      },
    },
  },
} satisfies Meta<typeof Slot>;

export default meta;
type Story = StoryObj<typeof meta>;

/** The title and the letter mark take the page's text colour, whichever mode is on. */
const followsTheMode: Story['play'] = async ({ canvas }) => {
  const title = canvas.getByText('Studio Example');
  const mark = canvas.getByText('S');
  const text = getComputedStyle(document.body).color;
  await waitFor(() => expect(getComputedStyle(title).color).toBe(text));
  await expect(getComputedStyle(mark).backgroundColor).toBe(text);
};

export const Light: Story = { globals: { mode: 'light' }, play: followsTheMode };

export const Dark: Story = {
  globals: { mode: 'dark' },
  play: async (context) => {
    await waitFor(() => expect(document.documentElement).toHaveAttribute('data-color-scheme', 'dark'));
    await followsTheMode(context);
  },
};
