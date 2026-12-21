import type { Meta, StoryObj } from '@storybook/react-vite';
import BrandView from './BrandView';

const meta = {
	title: 'Views/Brand assets',
	component: BrandView,
	parameters: { layout: 'fullscreen' },
} satisfies Meta<typeof BrandView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
