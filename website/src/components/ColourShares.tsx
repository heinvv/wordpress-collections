import { variables } from '../lib/variables';
import './ColourShares.css';

interface Props { shares: Array<{ name: string; share: number; value: string }> }

/** How much of each colour to use: a bar, and a legend with the same facts in words. */
export default function ColourShares( { shares }: Props ) {
	return (
		<>
			<div className="colour-shares" aria-hidden="true">
				{ shares.map( ( { name, share, value } ) => <i key={ name } style={ variables( { share, colour: value } ) } /> ) }
			</div>
			<ul className="plain-list colour-shares__legend">
				{ shares.map( ( { name, share, value } ) => <li key={ name }><i style={ variables( { colour: value } ) } />{ name } { share }%</li> ) }
			</ul>
		</>
	);
}
