import type { Meta, StoryObj } from '@storybook/react-vite';
import { appPictures } from '../stories/examples';
import HomeView from './HomeView';

const meta = {
	title: 'Views/Homepage',
	component: HomeView,
	parameters: { layout: 'fullscreen' },
	args: appPictures,
} satisfies Meta<typeof HomeView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
