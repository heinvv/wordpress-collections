import './Glazes.css';

export default function Glazes( { as = 'strip' }: { as?: 'strip' | 'picture' } ) {
	return <div className={ `glazes glazes--${ as }` } aria-hidden="true"><i /><i /><i /><i /><i /></div>;
}
