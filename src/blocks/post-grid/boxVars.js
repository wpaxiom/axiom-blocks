/**
 * Editor twin of the style loops in post-terms/render.php and
 * post-pagination/render.php, so the canvas shows the same chip or link box as
 * the frontend: plain attribute-to-variable pairs, per-side border widths with
 * a style fallback, per-corner radius and per-side padding. Every variable is
 * emitted only when its attribute is set.
 *
 * @param {Object} attributes     Block attributes.
 * @param {Object} options        Mapping.
 * @param {string} options.attr   Attribute prefix (`chip`, `pag`).
 * @param {string} options.cssVar Custom property prefix (`--ab-pc-term`).
 * @param {Object} options.pairs  Extra `{ '--var': 'attributeKey' }` pairs.
 * @return {Object} Style object.
 */
export function boxVars( attributes, { attr, cssVar, pairs } ) {
	const out = {};
	const put = ( name, key ) => {
		if ( attributes[ key ] ) {
			out[ name ] = attributes[ key ];
		}
	};

	Object.entries( pairs ).forEach( ( [ name, key ] ) => put( name, key ) );

	let anyWidth = false;
	[ 'Top', 'Right', 'Bottom', 'Left' ].forEach( ( side ) => {
		const width = attributes[ `${ attr }Border${ side }Width` ];
		if ( width ) {
			anyWidth = true;
			out[ `${ cssVar }-bw-${ side.toLowerCase() }` ] = width;
		}
	} );
	const borderStyle = attributes[ `${ attr }BorderStyle` ];
	if ( anyWidth || borderStyle ) {
		out[ `${ cssVar }-bs` ] = borderStyle || 'solid';
	}

	[
		[ 'tl', 'TopLeft' ],
		[ 'tr', 'TopRight' ],
		[ 'br', 'BottomRight' ],
		[ 'bl', 'BottomLeft' ],
	].forEach( ( [ corner, key ] ) =>
		put( `${ cssVar }-radius-${ corner }`, `${ attr }Radius${ key }` )
	);

	[
		[ 'pt', 'Top' ],
		[ 'pr', 'Right' ],
		[ 'pb', 'Bottom' ],
		[ 'pl', 'Left' ],
	].forEach( ( [ edge, key ] ) =>
		put( `${ cssVar }-${ edge }`, `${ attr }Padding${ key }` )
	);

	return out;
}
