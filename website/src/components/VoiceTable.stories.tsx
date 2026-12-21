import type { Meta, StoryObj } from '@storybook/react-vite';
import VoiceTable from './VoiceTable';

const meta = {
	title: 'Brand/Voice table',
	component: VoiceTable,
	args: { examples: [ { yes: 'Publish 3 changes', no: 'Submit' } ] },
} satisfies Meta<typeof VoiceTable>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
