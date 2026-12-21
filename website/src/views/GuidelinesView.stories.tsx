import type { Meta, StoryObj } from '@storybook/react-vite';
import GuidelinesView from './GuidelinesView';

const meta = {
	title: 'Views/Brand guidelines',
	component: GuidelinesView,
	parameters: { layout: 'fullscreen' },
} satisfies Meta<typeof GuidelinesView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
