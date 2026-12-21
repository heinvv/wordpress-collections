import './AppPicture.css';

export interface Picture { src: string; srcSet: string; width: number; height: number }
interface Props {
	wide: Picture;
	/** A picture of the app on a phone: there, the wide one would be too small to read. */
	phone: Picture;
	alt: string;
}

export default function AppPicture( { wide, phone, alt }: Props ) {
	return (
		<picture>
			<source media="(max-width: 600px)" srcSet={ phone.srcSet } sizes="92vw" width={ phone.width } height={ phone.height } />
			<img className="app-picture" src={ wide.src } srcSet={ wide.srcSet } sizes="(min-width: 1440px) 1312px, 92vw" width={ wide.width } height={ wide.height } fetchPriority="high" alt={ alt } />
		</picture>
	);
}
