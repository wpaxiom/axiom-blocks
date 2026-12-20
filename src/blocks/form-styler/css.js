/**
 * Form Styler CSS for the editor canvas. The PHP twin is FormStyler::css();
 * both read rules.json and emit only the values that are set, so everything
 * untouched keeps the form plugin's own look.
 */

import RULES from './rules.json';

const TYPOGRAPHY = {
	FontFamily: 'font-family',
	FontWeight: 'font-weight',
	FontSize: 'font-size',
	LineHeight: 'line-height',
	LetterSpacing: 'letter-spacing',
	TextTransform: 'text-transform',
	TextDecoration: 'text-decoration',
	TextAlign: 'text-align',
};

const ALIGN = {
	left: [ '0', 'auto' ],
	center: [ 'auto', 'auto' ],
	right: [ 'auto', '0' ],
};

const SIDES = [ 'Top', 'Right', 'Bottom', 'Left' ];
const CORNERS = [ 'TopLeft', 'TopRight', 'BottomRight', 'BottomLeft' ];

/* Mirrors FormStyler::clean(). */
export function clean( value ) {
	if ( value === null || value === undefined || typeof value === 'object' ) {
		return '';
	}
	const v = String( value ).trim();
	if ( ! v || /[;{}<>\\]|url\s*\(|expression|@import|\/\*/i.test( v ) ) {
		return '';
	}
	return v;
}

function declarations( rule, plugin, get ) {
	const out = [];
	const add = ( prop, value ) => {
		const v = clean( value );
		if ( v ) {
			out.push( `${ prop }:${ v }` );
		}
	};
	Object.entries( rule.color || {} ).forEach( ( [ key, prop ] ) =>
		add( prop, get( key ) )
	);
	if ( rule.typography ) {
		Object.entries( TYPOGRAPHY ).forEach( ( [ suffix, prop ] ) =>
			add( prop, get( rule.typography + suffix ) )
		);
	}
	if ( rule.edge ) {
		SIDES.forEach( ( side ) =>
			add(
				`border-${ side.toLowerCase() }-width`,
				get( `${ rule.edge }Border${ side }Width` )
			)
		);
		const width = SIDES.some(
			( side ) => !! get( `${ rule.edge }Border${ side }Width` )
		);
		add(
			'border-style',
			get( `${ rule.edge }BorderStyle` ) || ( width ? 'solid' : '' )
		);
		add( 'border-color', get( `${ rule.edge }BorderColor` ) );
	}
	if ( rule.radius ) {
		CORNERS.forEach( ( corner ) =>
			add(
				`border-${ corner
					.replace( /([a-z])([A-Z])/, '$1-$2' )
					.toLowerCase() }-radius`,
				get( `${ rule.radius }Radius${ corner }` )
			)
		);
	}
	if ( rule.pad ) {
		SIDES.forEach( ( side ) =>
			add(
				`padding-${ side.toLowerCase() }`,
				get( `${ rule.pad }Padding${ side }` )
			)
		);
	}
	const decls = { ...( rule.decls || {} ), ...( rule[ plugin ] || {} ) };
	Object.entries( decls ).forEach( ( [ key, templates ] ) => {
		const v = clean( get( key ) );
		if ( v ) {
			[]
				.concat( templates )
				.forEach( ( t ) => out.push( t.replace( '{v}', v ) ) );
		}
	} );
	if ( rule.align && ALIGN[ get( rule.align ) ] ) {
		const [ left, right ] = ALIGN[ get( rule.align ) ];
		out.push(
			'display:block',
			`margin-left:${ left }`,
			`margin-right:${ right }`
		);
	}
	return out;
}

export function formCss( plugin, scope, get ) {
	const targets = RULES.targets[ plugin ];
	if ( ! targets ) {
		return '';
	}
	return RULES.rules
		.map( ( rule ) => {
			const target = targets[ rule.target ];
			if ( ! target ) {
				return '';
			}
			const decls = declarations( rule, plugin, get );
			return decls.length
				? `${ scope } ${ targets.scope } ${ target }${
						rule.pseudo || ''
				  }{${ decls.join( ';' ) }}`
				: '';
		} )
		.join( '' );
}
