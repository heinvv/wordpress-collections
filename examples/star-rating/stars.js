( function () {
	const { React, registerFieldType } = window.wpCollections;
	const h = React.createElement;
	const starsKeptBetweenZeroAndFive = ( value ) => Math.max( 0, Math.min( 5, Math.trunc( Number( value ) ) || 0 ) );

	const Stars = ( { value, onChange, controlId, field } ) => {
		const current = starsKeptBetweenZeroAndFive( value );
		const valueAfterClick = ( star ) => ( star === current ? '' : String( star ) );
		return h(
			'div',
			{ id: controlId, role: 'radiogroup', 'aria-label': field.label, style: { display: 'flex', gap: 4 } },
			[ 1, 2, 3, 4, 5 ].map( ( star ) =>
				h(
					'button',
					{
						key: star,
						type: 'button',
						role: 'radio',
						'aria-checked': star === current,
						'aria-label': `${ star } of 5`,
						onClick: () => onChange( valueAfterClick( star ) ),
						style: { border: 0, padding: 0, background: 'none', cursor: 'pointer', font: 'inherit', fontSize: 24, color: star <= current ? '#e0a100' : 'inherit', opacity: star <= current ? 1 : 0.35 },
					},
					'★'
				)
			)
		);
	};

	registerFieldType( 'stars', {
		control: Stars,
		format: ( value ) => '★'.repeat( starsKeptBetweenZeroAndFive( value ) ),
	} );
} )();
