import type { Meta, StoryObj } from '@storybook/react-vite';
import Points from './Points';

const meta = {
	title: 'Components/Points',
	component: Points,
	parameters: { docs: { description: { component: 'A numbered row of short points.' } } },
	args: {
		title: 'Everything you need.',
		points: [
			{ title: 'Clean', text: 'You see your pages, products, posts and media.' },
			{ title: 'Light', text: 'Lists you can search, and forms with only the fields you use.' },
			{ title: 'Calm', text: 'Your changes wait in one list.' },
		],
	},
} satisfies Meta<typeof Points>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
