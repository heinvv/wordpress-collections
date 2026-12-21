import type { Meta, StoryObj } from '@storybook/react-vite';
import Imagery from './Imagery';

const meta = {
	title: 'Brand/Imagery',
	component: Imagery,
	parameters: { docs: { description: { component: 'Three examples of the abstract shapes of the brand.' } } },
} satisfies Meta<typeof Imagery>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
