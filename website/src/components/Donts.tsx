import { mark } from '../brand';
import Stage from './Stage';
import './Donts.css';

const donts = [
	{ text: 'Don’t rotate the mark.', mistake: 'rotated' },
	{ text: 'Don’t recolour the glazes.', mistake: 'recoloured' },
	{ text: 'Don’t stretch it.', mistake: 'stretched' },
	{ text: 'Don’t add effects.', mistake: 'shadow' },
	{ text: 'Don’t place it on blue. Use a white header.', mistake: 'on-blue' },
];

/** How not to use the logo. */
export default function Donts() {
	return (
		<ul className="plain-list donts">
			{ donts.map( ( { text, mistake } ) => (
				<li key={ mistake }>
					<Stage on={ mistake === 'on-blue' ? 'navy' : 'grey' }>
						<img className={ `donts__mark--${ mistake }` } src={ mark } alt="" width="72" height="72" />
						<span className="donts__cross" aria-hidden="true">✕</span>
					</Stage>
					{ text }
				</li>
			) ) }
		</ul>
	);
}
