import Stage, { type Backdrop } from './Stage';
import './LogoCard.css';

export interface Logo {
	name: string;
	text: string;
	/** The address of the files, without `.svg` or `.png`. */
	file: string;
	on: Backdrop;
	width: number;
	height: number;
	/** The kinds of file to download. */
	types?: string[];
}

/** One logo, with its downloads. */
export default function LogoCard( { name, text, file, on, width, height, types = [ 'svg', 'png' ] }: Logo ) {
	return (
		<div className="logo-card">
			<Stage on={ on }><img src={ `${ file }.svg` } alt="" width={ width } height={ height } loading="lazy" /></Stage>
			<div className="logo-card__about">
				<h3 className="logo-card__name">{ name }</h3>
				<p className="logo-card__text muted">{ text }</p>
				<p className="logo-card__files">
					{ types.map( ( type ) => (
						<a className="logo-card__file" key={ type } href={ `${ file }.${ type }` } download aria-label={ `${ name }, download ${ type.toUpperCase() }` }>{ type.toUpperCase() } <span aria-hidden="true">↓</span></a>
					) ) }
				</p>
			</div>
		</div>
	);
}
