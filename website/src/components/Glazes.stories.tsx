import type { Meta, StoryObj } from '@storybook/react-vite';
import Glazes from './Glazes';

const meta = {
	title: 'Brand/Glazes',
	component: Glazes,
	parameters: { docs: { description: { component: 'The five glazes of the mark, always in this order.' } } },
} satisfies Meta<typeof Glazes>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Strip: Story = {};
export const Picture: Story = { args: { as: 'picture' } };
