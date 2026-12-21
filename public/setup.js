/**
 * Collections → Setup: drag the field rows into another order, or into the side column,
 * or move them with the arrow buttons. The rows' hidden inputs carry the order and column.
 */
( function () {
	const table = document.querySelector( '.wpcollections-setup-fields' );
	if ( ! table ) {
		return;
	}
	const sections = Array.from( table.tBodies );
	let dragged = null;

	const speak = ( message ) => window.wp?.a11y?.speak( message );
	const label = ( row ) => row.dataset.label;
	const fieldRows = ( body ) => Array.from( body.rows ).filter( ( row ) => row.classList.contains( 'wpcollections-setup-field' ) );

	/** Keeps a row's column in step with the section it is in. */
	const settle = ( row ) => {
		row.querySelector( '[data-place]' ).value = row.parentElement.dataset.place;
	};

	const announce = ( row ) => {
		const body = row.parentElement;
		const at = fieldRows( body ).indexOf( row ) + 1;
		const where = body.dataset.title ? `${ body.dataset.title }, ` : '';
		speak( `${ label( row ) }: ${ where }${ at } of ${ fieldRows( body ).length }` );
	};

	/** One step up or down; past the end of a section the row goes into the next one. */
	const move = ( row, direction ) => {
		const body = row.parentElement;
		const rows = fieldRows( body );
		const at = rows.indexOf( row );
		const index = sections.indexOf( body );
		if ( 'up' === direction ) {
			if ( at > 0 ) {
				body.insertBefore( row, rows[ at - 1 ] );
			} else if ( index > 0 ) {
				sections[ index - 1 ].appendChild( row );
			}
		} else if ( at < rows.length - 1 ) {
			body.insertBefore( row, rows[ at + 1 ].nextSibling );
		} else if ( index < sections.length - 1 ) {
			const next = sections[ index + 1 ];
			const first = fieldRows( next )[ 0 ];
			next.insertBefore( row, first || null );
		}
		settle( row );
		announce( row );
	};

	table.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '[data-move]' );
		if ( button ) {
			move( button.closest( 'tr' ), button.dataset.move );
			button.focus();
		}
	} );

	// A row can only be dragged by its handle, so text in the label field can still be selected.
	table.addEventListener( 'mousedown', ( event ) => {
		const row = event.target.closest( '.wpcollections-setup-field' );
		if ( row ) {
			row.draggable = Boolean( event.target.closest( '.wpcollections-setup-handle' ) );
		}
	} );

	table.addEventListener( 'dragstart', ( event ) => {
		dragged = event.target.closest( '.wpcollections-setup-field' );
		if ( dragged ) {
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData( 'text/plain', label( dragged ) );
			dragged.classList.add( 'is-dragged' );
		}
	} );

	table.addEventListener( 'dragover', ( event ) => {
		const over = event.target.closest( 'tr' );
		if ( ! dragged || ! over || over === dragged || ! sections.includes( over.parentElement ) ) {
			return;
		}
		event.preventDefault();
		if ( over.classList.contains( 'wpcollections-setup-section' ) ) {
			over.after( dragged );
			return;
		}
		const box = over.getBoundingClientRect();
		if ( event.clientY < box.top + box.height / 2 ) {
			over.before( dragged );
		} else {
			over.after( dragged );
		}
	} );

	// The row is already in place; without this, some browsers open the dragged text as a link.
	table.addEventListener( 'drop', ( event ) => {
		if ( dragged ) {
			event.preventDefault();
		}
	} );

	table.addEventListener( 'dragend', () => {
		if ( dragged ) {
			dragged.classList.remove( 'is-dragged' );
			dragged.draggable = false;
			settle( dragged );
			announce( dragged );
			dragged = null;
		}
	} );
} )();
