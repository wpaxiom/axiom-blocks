/**
 * Image Gallery: filters, search, load more and the lightbox.
 *
 * Without this script every photo shows and opens its full image; the bar and
 * the buttons stay hidden.
 */
( function () {
	'use strict';

	const PATHS = {
		close: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		prev: '<path d="m15 18-6-6 6-6"/>',
		next: '<path d="m9 18 6-6-6-6"/>',
	};
	const svg = ( d ) =>
		'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		d +
		'</svg>';

	function init( root ) {
		if ( root.dataset.abIgReady ) {
			return;
		}
		root.dataset.abIgReady = '1';

		let cfg = {};
		try {
			cfg = JSON.parse( root.dataset.abIg || '{}' );
		} catch ( e ) {
			cfg = {};
		}
		const t = cfg.i18n || {};
		const per = parseInt( cfg.per, 10 ) || 0;
		const items = Array.prototype.slice.call(
			root.querySelectorAll( '.ab-ig__item' )
		);
		const bar = root.querySelector( '.ab-ig__bar' );
		const buttons = Array.prototype.slice.call(
			root.querySelectorAll( '.ab-ig__filter' )
		);
		const search = root.querySelector( '.ab-ig__search' );
		const empty = root.querySelector( '.ab-ig__empty' );
		const more = root.querySelector( '.ab-ig__more' );
		const status = root.querySelector( '.ab-ig__status' );

		let filter = cfg.start || '';
		let query = '';
		let limit = per;
		let autoLoads = 0;
		let sentinel = null;
		let observer = null;

		if ( bar ) {
			bar.hidden = false;
		}

		function matches( el ) {
			const tags = ' ' + ( el.dataset.f || '' ) + ' ';
			return (
				( ! filter || tags.indexOf( ' ' + filter + ' ' ) !== -1 ) &&
				( ! query || ( el.dataset.s || '' ).indexOf( query ) !== -1 )
			);
		}

		function hits() {
			return items.filter( matches );
		}

		function apply( announce ) {
			const found = hits();
			const visible = limit ? found.slice( 0, limit ) : found;
			items.forEach( function ( el ) {
				el.hidden = visible.indexOf( el ) === -1;
			} );
			const remaining = limit > 0 && found.length > limit;
			if ( empty ) {
				empty.hidden = found.length > 0;
			}
			if ( more ) {
				more.hidden = ! remaining || ( !! observer && autoLoads < 3 );
			}
			if ( sentinel ) {
				sentinel.hidden = ! remaining || autoLoads >= 3;
			}
			if ( announce && status ) {
				status.textContent =
					visible.length === 1
						? t.one || ''
						: ( t.shown || '%d' ).replace( '%d', visible.length );
			}
		}

		function loadMore( moveFocus ) {
			const before = hits().slice( 0, limit );
			limit += per;
			apply( true );
			if ( moveFocus ) {
				const next = hits()[ before.length ];
				const link = next && next.querySelector( 'a, [tabindex]' );
				if ( link ) {
					link.focus();
				}
			}
			if ( observer && sentinel ) {
				observer.unobserve( sentinel );
				observer.observe( sentinel );
			}
		}

		function reset() {
			limit = per;
			autoLoads = 0;
			apply( true );
			if ( observer && sentinel ) {
				observer.unobserve( sentinel );
				observer.observe( sentinel );
			}
		}

		buttons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				filter = btn.dataset.filter || '';
				buttons.forEach( function ( b ) {
					b.setAttribute(
						'aria-pressed',
						b === btn ? 'true' : 'false'
					);
				} );
				reset();
			} );
		} );

		if ( search ) {
			let timer = null;
			search.addEventListener( 'input', function () {
				clearTimeout( timer );
				timer = setTimeout( function () {
					query = search.value.trim().toLowerCase();
					reset();
				}, 150 );
			} );
		}

		if ( more ) {
			more.addEventListener( 'click', function () {
				loadMore( true );
			} );
		}

		if (
			per &&
			cfg.more === 'scroll' &&
			'IntersectionObserver' in window
		) {
			sentinel = document.createElement( 'div' );
			sentinel.className = 'ab-ig__sentinel';
			sentinel.setAttribute( 'aria-hidden', 'true' );
			root.insertBefore( sentinel, more );
			observer = new window.IntersectionObserver(
				function ( entries ) {
					const seen = entries.some( function ( e ) {
						return e.isIntersecting;
					} );
					if ( seen && autoLoads < 3 && hits().length > limit ) {
						autoLoads++;
						loadMore( false );
					}
				},
				{ rootMargin: '200px 0px' }
			);
			observer.observe( sentinel );
		}

		apply( false );

		if ( cfg.lightbox ) {
			lightbox( root, items, matches, cfg, t );
		}
	}

	function lightbox( root, items, matches, cfg, t ) {
		let dialog = null;
		let img = null;
		let caption = null;
		let counter = null;
		let thumbs = null;
		let prev = null;
		let next = null;
		let list = [];
		let index = 0;
		let returnTo = null;

		function button( cls, label, path ) {
			const b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'ab-ig-lb__btn ' + cls;
			b.setAttribute( 'aria-label', label || '' );
			b.innerHTML = svg( path );
			return b;
		}

		function build() {
			dialog = document.createElement( 'dialog' );
			dialog.className = 'ab-ig-lb';
			dialog.setAttribute( 'aria-label', t.dialog || '' );

			counter = document.createElement( 'p' );
			counter.className = 'ab-ig-lb__counter';
			const close = button( 'ab-ig-lb__close', t.close, PATHS.close );
			prev = button( 'ab-ig-lb__prev', t.prev, PATHS.prev );
			next = button( 'ab-ig-lb__next', t.next, PATHS.next );

			const figure = document.createElement( 'figure' );
			figure.className = 'ab-ig-lb__figure';
			img = document.createElement( 'img' );
			img.className = 'ab-ig-lb__img';
			img.alt = '';
			caption = document.createElement( 'figcaption' );
			caption.className = 'ab-ig-lb__caption';
			figure.appendChild( img );
			figure.appendChild( caption );

			thumbs = document.createElement( 'ul' );
			thumbs.className = 'ab-ig-lb__thumbs';

			[ counter, close, prev, next, figure, thumbs ].forEach(
				function ( el ) {
					dialog.appendChild( el );
				}
			);
			root.appendChild( dialog );

			close.addEventListener( 'click', function () {
				dialog.close();
			} );
			prev.addEventListener( 'click', function () {
				show( index - 1 );
			} );
			next.addEventListener( 'click', function () {
				show( index + 1 );
			} );
			dialog.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowLeft' ) {
					show( index - 1 );
				} else if ( e.key === 'ArrowRight' ) {
					show( index + 1 );
				}
			} );
			dialog.addEventListener( 'click', function ( e ) {
				if ( e.target === dialog || e.target === figure ) {
					dialog.close();
				}
			} );
			let startX = null;
			figure.addEventListener( 'pointerdown', function ( e ) {
				startX = e.clientX;
			} );
			figure.addEventListener( 'pointerup', function ( e ) {
				if ( startX === null ) {
					return;
				}
				const dx = e.clientX - startX;
				startX = null;
				if ( Math.abs( dx ) > 50 ) {
					show( index + ( dx < 0 ? 1 : -1 ) );
				}
			} );
			dialog.addEventListener( 'close', function () {
				document.documentElement.classList.remove( 'ab-ig-lb-open' );
				if ( returnTo ) {
					returnTo.focus();
				}
			} );
		}

		function show( i ) {
			index = ( i + list.length ) % list.length;
			const el = list[ index ];
			const link = el.querySelector( 'a.ab-ig__link' );
			const photo = el.querySelector( 'img' );
			img.src = link ? link.href : photo.currentSrc || photo.src;
			img.alt = photo ? photo.alt : '';
			const text = el.dataset.caption || '';
			caption.textContent = cfg.caption ? text : '';
			caption.hidden = ! cfg.caption || ! text;
			counter.hidden = ! cfg.counter;
			counter.textContent = cfg.counter
				? ( t.of || '%1$d / %2$d' )
						.replace( '%1$d', index + 1 )
						.replace( '%2$d', list.length )
				: '';
			prev.hidden = list.length < 2;
			next.hidden = list.length < 2;
			Array.prototype.forEach.call(
				thumbs.querySelectorAll( 'button' ),
				function ( b, n ) {
					b.setAttribute(
						'aria-current',
						n === index ? 'true' : 'false'
					);
					if ( n === index ) {
						b.scrollIntoView( {
							block: 'nearest',
							inline: 'nearest',
						} );
					}
				}
			);
			const after =
				list[ ( index + 1 ) % list.length ].querySelector(
					'a.ab-ig__link'
				);
			if ( after ) {
				new window.Image().src = after.href;
			}
		}

		function open( el ) {
			if ( ! dialog ) {
				build();
			}
			list = items.filter( function ( item ) {
				return ! item.hidden && matches( item );
			} );
			thumbs.textContent = '';
			thumbs.hidden = ! cfg.thumbs;
			if ( cfg.thumbs ) {
				list.forEach( function ( item, n ) {
					const li = document.createElement( 'li' );
					const b = document.createElement( 'button' );
					b.type = 'button';
					b.setAttribute(
						'aria-label',
						( t.of || '%1$d / %2$d' )
							.replace( '%1$d', n + 1 )
							.replace( '%2$d', list.length )
					);
					const im = document.createElement( 'img' );
					im.src = item.dataset.thumb || '';
					im.alt = '';
					im.loading = 'lazy';
					b.appendChild( im );
					b.addEventListener( 'click', function () {
						show( n );
					} );
					li.appendChild( b );
					thumbs.appendChild( li );
				} );
			}
			returnTo = el.querySelector( 'a.ab-ig__link' );
			document.documentElement.classList.add( 'ab-ig-lb-open' );
			dialog.showModal();
			show( Math.max( 0, list.indexOf( el ) ) );
		}

		items.forEach( function ( el ) {
			const link = el.querySelector( 'a.ab-ig__link' );
			if ( ! link || typeof window.HTMLDialogElement !== 'function' ) {
				return;
			}
			link.addEventListener( 'click', function ( e ) {
				if ( e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 ) {
					return;
				}
				e.preventDefault();
				open( el );
			} );
		} );
	}

	function initAll() {
		document.querySelectorAll( '.ab-ig[data-ab-ig]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	window.addEventListener( 'axiom-blocks-content-loaded', initAll );
} )();
