import { squares, type Square } from '../tidy';
import { variables } from '../lib/variables';
import './TidySquares.css';

/** Where a square goes. The motion itself is in TidySquares.css. */
function places( { column, row, tone, steps }: Square ) {
	return variables( {
		column: column + 1,
		row: row + 1,
		tone,
		delay: `${ ( ( column + row ) * .04 ).toFixed( 2 ) }s`,
		...Object.fromEntries( steps.flatMap( ( step, i ) => [
			[ `place-${ i + 1 }`, `${ ( step.column - column ) * 100 }%,${ ( step.row - row ) * 100 }%` ],
			[ `shown-${ i + 1 }`, Number( step.visible ) ],
			[ `tone-${ i + 1 }`, step.tone ],
		] ) ),
	} );
}

/** The moving squares of the homepage. Decoration, so screen readers skip it. */
export default function TidySquares() {
	return (
		<div className="tidy-squares" aria-hidden="true">
			{ squares().map( ( square ) => (
				<div key={ `${ square.column },${ square.row }` } className={ `tidy-squares__square${ square.vermilion ? ' tidy-squares__square--vermilion' : '' }` } style={ places( square ) }><i /></div>
			) ) }
		</div>
	);
}
