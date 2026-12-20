import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, fn, screen, userEvent } from 'storybook/test';
import { ConfirmDialog } from './ConfirmDialog';

const meta = {
  title: 'Components/Confirm dialog',
  component: ConfirmDialog,
  parameters: {
    docs: {
      description: {
        component: 'Asks before anything that cannot be undone, and says what will happen. A risky action gets a red button.',
        story: { inline: false, iframeHeight: 280 },
      },
    },
  },
  args: { isOpen: true, onConfirm: fn(), onCancel: fn() },
} satisfies Meta<typeof ConfirmDialog>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Publish: Story = {
  args: { title: 'Publish 3 changes?', text: 'They appear on the website right away.', confirmLabel: 'Publish' },
  play: async ({ args }) => {
    await userEvent.click(await screen.findByRole('button', { name: 'Publish' }));
    await expect(args.onConfirm).toHaveBeenCalledOnce();
  },
};

export const RemoveEntry: Story = {
  args: { title: 'Remove this entry?', text: 'It disappears from the website right away.', confirmLabel: 'Remove entry', isRisky: true },
  play: async ({ args }) => {
    await userEvent.click(await screen.findByRole('button', { name: 'Cancel' }));
    await expect(args.onCancel).toHaveBeenCalledOnce();
    await expect(args.onConfirm).not.toHaveBeenCalled();
  },
};
