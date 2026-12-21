import { variables } from '../lib/variables';
import './Swatches.css';

export interface Colour { name: string; value: string }

export default function Swatches( { colours }: { colours: Colour[] } ) {
	return (
		<ul className="plain-list swatches">
			{ colours.map( ( { name, value } ) => (
				<li className="swatches__colour" key={ name }><span className="swatches__sample" style={ variables( { colour: value } ) } />{ name }<code className="swatches__value">{ value }</code></li>
			) ) }
		</ul>
	);
}
