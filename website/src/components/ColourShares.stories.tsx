import type { Meta, StoryObj } from '@storybook/react-vite';
import ColourShares from './ColourShares';

const meta = {
	title: 'Brand/Colour shares',
	component: ColourShares,
	parameters: { docs: { description: { component: 'How much of each colour to use.' } } },
	args: { shares: [ { name: 'Paper', share: 70, value: '#fafafa' }, { name: 'Ink', share: 20, value: '#141414' }, { name: 'Vermilion', share: 10, value: '#f0441a' } ] },
} satisfies Meta<typeof ColourShares>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
