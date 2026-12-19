import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect, fn, userEvent, waitFor } from 'storybook/test';
import { SearchInput } from './SearchInput';

const meta = {
  title: 'Components/Search input',
  component: SearchInput,
  parameters: {
    docs: { description: { component: 'Searches as you type, 300 ms after the last key, so the list does not reload on every letter.' } },
  },
  args: { label: 'Search boats', value: '', onSearch: fn() },
} satisfies Meta<typeof SearchInput>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Empty: Story = {};

export const SearchesAfterTyping: Story = {
  play: async ({ args, canvas }) => {
    await userEvent.type(canvas.getByRole('searchbox', { name: 'Search boats' }), 'tender');
    await expect(args.onSearch).not.toHaveBeenCalled();
    await waitFor(() => expect(args.onSearch).toHaveBeenCalledExactlyOnceWith('tender'));
  },
};
