import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import { StateTag } from './StateTag';

const meta = {
  title: 'Components/State tag',
  component: StateTag,
  parameters: {
    docs: {
      description: {
        component: 'Says that an entry is not on the website as shown. Amber means "waiting to go live" and is used for nothing else.',
      },
    },
  },
} satisfies Meta<typeof StateTag>;

export default meta;
type Story = StoryObj<typeof meta>;

export const New: Story = {
  args: { state: 'new', visible: true },
  play: async ({ canvas }) => expect(canvas.getByText('New')).toBeInTheDocument(),
};

export const Edited: Story = {
  args: { state: 'edited', visible: true },
  play: async ({ canvas }) => expect(canvas.getByText('Edited')).toBeInTheDocument(),
};

export const Hidden: Story = {
  args: { state: 'unchanged', visible: false },
  play: async ({ canvas }) => expect(canvas.getByText('Hidden')).toBeInTheDocument(),
};

export const Scheduled: Story = {
  args: { state: 'unchanged', visible: true, status: 'future' },
  parameters: { docs: { description: { story: 'Visible from its publish date, which is in the future.' } } },
  play: async ({ canvas }) => expect(canvas.getByText('Scheduled')).toBeInTheDocument(),
};

export const Private: Story = {
  args: { state: 'unchanged', visible: true, status: 'private' },
  parameters: { docs: { description: { story: 'Only people who can edit it see it on the website.' } } },
  play: async ({ canvas }) => expect(canvas.getByText('Private')).toBeInTheDocument(),
};

export const OnTheWebsite: Story = {
  args: { state: 'unchanged', visible: true },
  parameters: { docs: { description: { story: 'An unchanged, visible entry shows no tag at all.' } } },
  play: async ({ canvasElement }) => expect(canvasElement).toBeEmptyDOMElement(),
};
