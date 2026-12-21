import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import Button from './Button';

const meta = {
	title: 'Components/Button',
	component: Button,
	parameters: { docs: { description: { component: 'A link that looks like a button. Use the quiet one for a second choice, on navy only.' } } },
	args: { href: '#', children: 'Download the plugin' },
} satisfies Meta<typeof Button>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Primary: Story = {
	play: async ( { canvas } ) => expect( canvas.getByRole( 'link', { name: 'Download the plugin' } ) ).toHaveAttribute( 'href', '#' ),
};

export const Small: Story = { args: { small: true, children: 'Download' } };

export const Quiet: Story = {
	args: { quiet: true, children: 'Read the documentation' },
	decorators: [ ( Story ) => <div className="on-navy"><div className="wrap"><Story /></div></div> ],
};
