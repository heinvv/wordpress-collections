import type { Meta, StoryObj } from '@storybook/react-vite';
import { appPictures } from '../stories/examples';
import AppPicture from './AppPicture';

const meta = {
	title: 'Components/App picture',
	component: AppPicture,
	decorators: [ ( Story ) => <><div className="on-navy"><p className="wrap">The end of the hero<br /><br /><br /><br /></p></div><div className="wrap"><Story /></div></> ],
	parameters: { layout: 'fullscreen', docs: { description: { component: 'The app, below the hero. A phone gets a picture of the app on a phone.' } } },
	args: { ...appPictures, alt: 'The Collections app, open at Products' },
} satisfies Meta<typeof AppPicture>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
