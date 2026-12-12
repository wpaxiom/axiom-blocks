/**
 * Site catalog lookup for profile links. Mirrors inc/Blocks/ProfileLinks.php.
 */
import SITES from './links.json';

export function siteFor( url ) {
	let parsed;
	try {
		parsed = new URL( url );
	} catch ( e ) {
		return SITES[ '*' ];
	}
	const scheme = parsed.protocol.slice( 0, -1 );
	if ( SITES[ scheme ] ) {
		return SITES[ scheme ];
	}
	const parts = parsed.hostname.toLowerCase().split( '.' );
	for ( let i = 0; i < parts.length; i++ ) {
		const site = SITES[ parts.slice( i ).join( '.' ) ];
		if ( site ) {
			return site;
		}
	}
	return SITES[ '*' ];
}
