import './Glazes.css';

/** The five glazes of the mark: as a thin strip, or as a picture. Decoration, so screen readers skip it. */
export default function Glazes( { as = 'strip' }: { as?: 'strip' | 'picture' } ) {
	return <div className={ `glazes glazes--${ as }` } aria-hidden="true"><i /><i /><i /><i /><i /></div>;
}
