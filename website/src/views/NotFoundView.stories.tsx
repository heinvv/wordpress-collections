import type { Meta, StoryObj } from '@storybook/react-vite';
import NotFoundView from './NotFoundView';

const meta = {
	title: 'Views/Page not found',
	component: NotFoundView,
	parameters: { layout: 'fullscreen' },
} satisfies Meta<typeof NotFoundView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
