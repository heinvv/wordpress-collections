import Button from '@mui/material/Button';
import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, fn, userEvent } from 'storybook/test';
import { Empty, Loading, Problem } from './Notices';

const meta: Meta<{ onRetry: () => void }> = {
  title: 'Components/Notices',
  parameters: { docs: { description: { component: 'What a page shows while it loads, when it fails, and when there is nothing in it.' } } },
};

export default meta;
type Story = StoryObj<typeof meta>;

export const IsLoading: Story = {
  render: () => <Loading />,
  play: async ({ canvas }) => expect(canvas.getByRole('progressbar', { name: 'Loading' })).toBeInTheDocument(),
};

export const LoadFailed: Story = {
  args: { onRetry: fn() },
  render: (args) => <Problem error={new Error('The website did not answer. Check your connection and try again.')} onRetry={args.onRetry} />,
  play: async ({ args, canvas }) => {
    await userEvent.click(canvas.getByRole('button', { name: 'Try again' }));
    await expect(args.onRetry).toHaveBeenCalledOnce();
  },
};

export const NothingYet: Story = {
  render: () => <Empty title="No boats yet" text="Boats you add appear here." action={<Button>Add boat</Button>} />,
};
