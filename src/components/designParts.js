/**
 * Short forms for a block's DESIGN declaration. A part prefix `p` ("card") maps
 * to the attribute keys `pBorderTopWidth`, `pRadiusTopLeft` and so on.
 */

import { __ } from '@wordpress/i18n';

export const edge = ( p, extra = {} ) => ( {
	widthKeys: [ 'Top', 'Right', 'Bottom', 'Left' ].map(
		( s ) => `${ p }Border${ s }Width`
	),
	styleKey: `${ p }BorderStyle`,
	colorKey: `${ p }BorderColor`,
	max: 12,
	...extra,
} );

export const corners = ( p, extra = {} ) => ( {
	keys: [ 'TopLeft', 'TopRight', 'BottomRight', 'BottomLeft' ].map(
		( c ) => `${ p }Radius${ c }`
	),
	max: 64,
	...extra,
} );

export const px = ( bind, label, max, extra = {} ) => ( {
	bind,
	label,
	min: 0,
	max,
	units: [ 'px', 'em', 'rem' ],
	...extra,
} );

export const color = ( bind, label = __( 'Text', 'axiom-blocks' ) ) => ( {
	bind,
	label,
} );

/* Number attribute: without `numeric` the row saves "8px", which is dropped on
 * reload. */
export const hoverLift = () => ( {
	bind: 'hoverLift',
	label: __( 'Hover lift', 'axiom-blocks' ),
	min: 0,
	max: 24,
	default: 0,
	numeric: true,
} );
