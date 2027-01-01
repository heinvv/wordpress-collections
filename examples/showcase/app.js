( function () {
	const { React, registerFieldType, registerFieldControl, registerSlot, registerCheck, on } = window.wpCollections;
	const h = React.createElement;
	const events = window.collectionsShowcase.events;
	const dayInMilliseconds = 24 * 60 * 60 * 1000;
	const vatRate = 0.21;

	const starsKeptBetweenZeroAndFive = ( value ) => Math.max( 0, Math.min( 5, Math.trunc( Number( value ) ) || 0 ) );

	const Stars = ( { value, onChange, controlId, field } ) => {
		const current = starsKeptBetweenZeroAndFive( value );
		const valueAfterClick = ( star ) => ( star === current ? '' : String( star ) );
		return h(
			'div',
			{ id: controlId, role: 'radiogroup', 'aria-label': field.label, className: 'showcase-stars' },
			[ 1, 2, 3, 4, 5 ].map( ( star ) =>
				h(
					'button',
					{
						key: star,
						type: 'button',
						role: 'radio',
						'aria-checked': star === current,
						'aria-label': `${ star } of 5`,
						className: star <= current ? 'showcase-stars__star showcase-stars__star--on' : 'showcase-stars__star',
						onClick: () => onChange( valueAfterClick( star ) ),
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

	registerFieldControl( {
		control: 'price-with-vat',
		render: ( props ) => {
			const amount = parseFloat( props.value );
			return h(
				'div',
				null,
				h( props.Default, props ),
				h( 'small', { className: 'showcase-hint' }, isNaN( amount ) ? '' : `With VAT: ${ ( amount * ( 1 + vatRate ) ).toFixed( 2 ) }` )
			);
		},
	} );

	registerCheck( ( values, { collection } ) => {
		const start = values[ 'meta:start_date' ];
		const end = values[ 'meta:end_date' ];
		if ( events === collection && start && end && end < start ) {
			return { 'meta:end_date': 'The event cannot end before it starts.' };
		}
	} );

	on( 'published', ( { kind, id, status } ) => {
		window.dataLayer?.push( { event: 'collections_publish', kind, id, status } );
	} );
	on( 'created', ( { collection, id } ) => {
		console.info( `A new ${ collection } was saved with id ${ id }.` );
	} );

	registerSlot( 'header', ( { person, canAdminister } ) =>
		canAdminister ? null : h( 'span', { className: 'showcase-hint' }, `Hi ${ person.name }, the summer programme goes online on Friday.` )
	);

	registerSlot( 'collection.top', ( { collection } ) =>
		events === collection ? h( 'p', { className: 'showcase-hint' }, 'Archived events stay in the list. Only an administrator can remove them.' ) : null
	);

	const daysUntil = ( date ) => Math.ceil( ( new Date( `${ date }T00:00:00` ) - new Date() ) / dayInMilliseconds );

	registerSlot( 'entry.aside', ( { collection, entry } ) => {
		const start = entry.values[ 'meta:start_date' ];
		if ( events !== collection || ! start ) {
			return null;
		}
		const days = daysUntil( start );
		const text = days > 1 ? `Starts in ${ days } days` : days === 1 ? 'Starts tomorrow' : days === 0 ? 'Starts today' : 'Has started';
		return h( 'div', { className: 'wpc-card' }, h( 'span', { className: 'wpc-mark' }, '⏱' ), h( 'span', { className: 'wpc-title' }, text ) );
	} );

	registerSlot( 'entry.actions', ( { collection, entry } ) => {
		const link = entry.values[ 'showcase-tickets:link' ];
		return events === collection && link ? h( 'a', { href: link, target: '_blank', rel: 'noreferrer' }, 'Ticket shop' ) : null;
	} );
} )();
