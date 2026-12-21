import { useState } from 'react';

const Counted = ( { Default, ...props } ) => {
	const [ isLong, setIsLong ] = useState( false );
	const length = ( props.value ?? '' ).length;

	return (
		<>
			<Default { ...props } />
			<button type="button" onClick={ () => setIsLong( ! isLong ) } style={ { alignSelf: 'start', border: 0, padding: 0, background: 'none', color: 'inherit', font: 'inherit', cursor: 'pointer' } }>
				{ isLong ? `${ length } characters, spaces included` : `${ length } characters` }
			</button>
		</>
	);
};

window.wpCollections.registerFieldControl( { match: { type: 'text' }, render: Counted } );
