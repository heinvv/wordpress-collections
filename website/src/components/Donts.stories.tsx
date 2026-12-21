import type { Meta, StoryObj } from '@storybook/react-vite';
import Donts from './Donts';

const meta = {
	title: 'Brand/Donts',
	component: Donts,
	parameters: { docs: { description: { component: 'How not to use the logo.' } } },
} satisfies Meta<typeof Donts>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
