import type { Meta, StoryObj } from '@storybook/react-vite';
import { expect } from 'storybook/test';
import { logos } from '../brand';
import LogoCard from './LogoCard';

const meta = {
	title: 'Brand/Logo card',
	component: LogoCard,
	parameters: { docs: { description: { component: 'One logo, with its downloads.' } } },
	args: logos[ 0 ],
} satisfies Meta<typeof LogoCard>;

export default meta;
type Story = StoryObj<typeof meta>;

export const OnGrey: Story = {
	play: async ( { canvas } ) => expect( canvas.getByRole( 'link', { name: 'Glazed mark, download SVG' } ) ).toHaveAttribute( 'href', '/brand/collections-mark.svg' ),
};
export const OnDark: Story = { args: logos.find( ( { on } ) => on === 'dark' ) };
export const OnVermilion: Story = { args: logos.find( ( { on } ) => on === 'vermilion' ) };
export const OtherFiles: Story = {
	args: logos.find( ( { types } ) => types ),
	play: async ( { canvas } ) => expect( canvas.getByRole( 'link', { name: 'Favicon, download ICO' } ) ).toBeVisible(),
};
