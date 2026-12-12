/**
 * Style attributes to CSS custom properties, from a block's vars.json. The PHP
 * twin is inc/Blocks/StyleVars.php and both read the same file, so the canvas
 * and the page cannot drift.
 *
 * vars.json: `prefix` ("--ab-team"), `vars` (attribute names, one variable each)
 * and `backgrounds` (BackgroundControl prefixes). `cardShadowHover` becomes
 * `--ab-team-card-shadow-hover`.
 */

import { getBackgroundVars } from './BackgroundControl';
import { resolveResponsive } from './responsive';

/* "border" is shortened because core styles any element whose style attribute
 * contains names such as "border-width". */
export const styleVarName = ( prefix, attr ) =>
	`${ prefix }-${ attr
		.replace( /[A-Z]/g, ( c ) => `-${ c.toLowerCase() }` )
		.replace( 'border', 'bd' ) }`;

export function styleVars( attrs, spec, device = 'Desktop' ) {
	const out = {};
	spec.vars.forEach( ( key ) => {
		const value = resolveResponsive( attrs, key, device );
		if ( value !== '' && value != null ) {
			out[ styleVarName( spec.prefix, key ) ] = String( value );
		}
	} );
	( spec.backgrounds || [] ).forEach( ( prefix ) => {
		const varPrefix = styleVarName( spec.prefix, prefix );
		// A color picked before a type is chosen saves without one and still paints.
		const color = attrs[ `${ prefix }BgColor` ];
		if ( color ) {
			out[ `${ varPrefix }-bg` ] = color;
		}
		Object.assign( out, getBackgroundVars( attrs, { prefix, varPrefix } ) );
	} );
	return out;
}
