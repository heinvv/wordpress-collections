import { variables } from '../lib/variables';
import './ColourShares.css';

interface Props { shares: Array<{ name: string; share: number; value: string }> }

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
