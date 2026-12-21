/** Example content that several stories share. */
import phone from '../assets/app-phone.png?url';
import wide from '../assets/app.png?url';
import type { DocsGroup } from '../components/DocsMenu';

export const appPictures = {
	wide: { src: wide, srcSet: `${ wide } 2624w`, width: 1312, height: 820 },
	phone: { src: phone, srcSet: `${ phone } 1170w`, width: 390, height: 620 },
};

export const docsGroups: DocsGroup[] = [
	{ name: 'Start', links: [
		{ href: '#install', title: 'Install', description: 'From download to your first change.' },
		{ href: '#guide', title: 'A tour of the app', description: 'What Collections Dashboard does, one screen at a time.', current: true },
	] },
	{ name: 'For developers', links: [
		{ href: '#slots', title: 'Slots', description: 'Put your own content, such as agency branding, in the app.' },
	] },
];
