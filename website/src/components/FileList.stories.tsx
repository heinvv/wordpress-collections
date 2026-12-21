import type { Meta, StoryObj } from '@storybook/react-vite';
import { files } from '../brand';
import FileList from './FileList';

const meta = {
	title: 'Brand/File list',
	component: FileList,
	args: { files },
} satisfies Meta<typeof FileList>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
