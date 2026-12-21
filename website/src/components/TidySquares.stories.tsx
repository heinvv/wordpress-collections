import type { Meta, StoryObj } from '@storybook/react-vite';
import TidySquares from './TidySquares';

const meta = {
	title: 'Components/Tidy squares',
	component: TidySquares,
	decorators: [ ( Story ) => <div className="on-navy"><div className="wrap"><Story /></div></div> ],
	parameters: { layout: 'fullscreen', docs: { description: { component: 'The squares of the homepage: scattered, then tidied into blocks, in a loop of 24 seconds. They stand still for people who asked their device for less motion.' } } },
} satisfies Meta<typeof TidySquares>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
