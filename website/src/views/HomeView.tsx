import AppPicture, { type Picture } from '../components/AppPicture';
import Closing from '../components/Closing';
import Hero from '../components/Hero';
import Points from '../components/Points';

const points = [
	{ title: 'Clean', text: 'You see your pages, products, posts and media. Plugin notices, settings and tools stay in the WordPress admin.' },
	{ title: 'Light', text: 'Lists you can search, forms with only the fields you use, and light or dark mode.' },
	{ title: 'Calm', text: 'Your changes wait in one list. Check them, then publish them together.' },
	{ title: 'Yours', text: 'It opens at your own web address, in your own colours. Your content stays in WordPress.' },
];

export default function HomeView( { wide, phone }: { wide: Picture; phone: Picture } ) {
	return (
		<>
			<Hero />
			<div className="wrap">
				<AppPicture wide={ wide } phone={ phone } alt="The Collections app, open at Products: four mugs with their price and stock, and one change that is not on the website yet" />
				<Points id="product" title="Everything you need. Nothing you don’t." points={ points } />
			</div>
			<Closing />
		</>
	);
}
