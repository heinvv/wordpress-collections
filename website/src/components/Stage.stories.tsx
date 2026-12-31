import type { Meta, StoryObj } from '@storybook/react-vite';
import Stage from './Stage';

const logo = ( name: string ) => <img src={ `/brand/collections-${ name }.svg` } alt="" width="264" height="32" />;

const meta = {
	title: 'Brand/Stage',
	component: Stage,
	parameters: { docs: { description: { component: 'The background that shows a logo.' } } },
	args: { children: logo( 'logo-dark-lettering' ) },
} satisfies Meta<typeof Stage>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Grey: Story = {};
export const Dark: Story = { args: { on: 'dark', children: logo( 'logo-light-lettering' ) } };
export const Vermilion: Story = { args: { on: 'vermilion', children: logo( 'logo-on-vermilion' ) } };
export const Navy: Story = { args: { on: 'navy' } };
