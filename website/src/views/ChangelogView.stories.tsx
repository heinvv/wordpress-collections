import type { Meta, StoryObj } from '@storybook/react-vite';
import ChangelogView from './ChangelogView';

const meta = {
	title: 'Views/Changelog',
	component: ChangelogView,
	parameters: { layout: 'fullscreen' },
	args: { releases: [ { version: '0.2.0', changes: [ 'Something new.', 'Something better.' ] }, { version: '0.1.0', changes: [ 'First version.' ] } ] },
} satisfies Meta<typeof ChangelogView>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
