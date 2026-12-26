// The control and the text for fields of the type `stars`. No build step: React comes from the app.
( function () {
	const { React, registerFieldType } = window.wpCollections;
	const h = React.createElement;
	// A stored value can be anything, such as -1 or 1e9 typed in wp-admin: keep it to 0–5.
	const stars = ( value ) => Math.max( 0, Math.min( 5, Math.trunc( Number( value ) ) || 0 ) );

	const Stars = ( { value, onChange, controlId, field } ) => {
		const current = stars( value );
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
						// A second click on the chosen star empties the field.
						onClick: () => onChange( star === current ? '' : String( star ) ),
						style: { border: 0, padding: 0, background: 'none', cursor: 'pointer', font: 'inherit', fontSize: 24, color: star <= current ? '#e0a100' : 'inherit', opacity: star <= current ? 1 : 0.35 },
					},
					'★'
				)
			)
		);
	};

	registerFieldType( 'stars', {
		control: Stars,
		// In the list, the review and previews.
		format: ( value ) => '★'.repeat( stars( value ) ),
	} );
} )();
