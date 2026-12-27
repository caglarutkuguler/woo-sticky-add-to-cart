( function () {
	'use strict';

	var config = window.megvSaRecent;
	var KEY = 'megv_sa_recent';
	if ( ! config ) {
		return;
	}

	// A consent tool can set window.megvSaStorageAllowed = false before this script runs.
	function allowed() {
		return false !== window.megvSaStorageAllowed;
	}

	function read() {
		try {
			var list = JSON.parse( window.localStorage.getItem( KEY ) || '[]' );
			return Array.isArray( list ) ? list.filter( function ( id ) {
				return Number.isInteger( id ) && id > 0;
			} ) : [];
		} catch ( e ) {
			return [];
		}
	}

	function write( list ) {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( list.slice( 0, config.keep ) ) );
		} catch ( e ) {}
	}

	var section = document.querySelector( '[data-megv-sa="recent"]' );
	var before = read();

	// A page that is only prepared in advance (speculation rules) has not been viewed yet.
	function remember() {
		if ( config.current && allowed() ) {
			write( [ config.current ].concat( read().filter( function ( id ) {
				return id !== config.current;
			} ) ) );
		}
	}
	if ( document.prerendering ) {
		document.addEventListener( 'prerenderingchange', remember, { once: true } );
	} else {
		remember();
	}

	var ids = before.filter( function ( id ) {
		return id !== config.current;
	} );
	if ( ! section || ! ids.length || ! allowed() ) {
		return;
	}

	function card( item ) {
		var li = document.createElement( 'li' );
		var link = document.createElement( 'a' );
		var image = document.createElement( 'img' );
		var name = document.createElement( 'span' );
		var price = document.createElement( 'span' );

		link.href = item.url;
		image.src = item.image;
		image.alt = '';
		image.width = 300;
		image.height = 300;
		image.loading = 'lazy';
		name.className = 'megv-sa-recent__name';
		name.textContent = item.name;
		price.className = 'megv-sa-recent__price price';
		// Price markup made and filtered by the shop itself.
		price.innerHTML = item.price;

		link.appendChild( image );
		link.appendChild( name );
		link.appendChild( price );
		li.appendChild( link );
		return li;
	}

	var url = new URL( config.url, window.location.href );
	url.searchParams.set( 'ids', ids.join( ',' ) );

	window.fetch( url.toString(), {
		credentials: 'same-origin',
		headers: config.nonce ? { 'X-WP-Nonce': config.nonce } : {}
	} ).then( function ( response ) {
		return response.ok ? response.json() : [];
	} ).then( function ( items ) {
		if ( ! Array.isArray( items ) || ! items.length ) {
			return;
		}
		var list = section.querySelector( 'ul' );
		items.slice( 0, parseInt( section.getAttribute( 'data-count' ), 10 ) || 4 ).forEach( function ( item ) {
			list.appendChild( card( item ) );
		} );
		section.hidden = false;
	} ).catch( function () {} );

	section.querySelector( '.megv-sa-recent__clear' ).addEventListener( 'click', function () {
		try {
			window.localStorage.removeItem( KEY );
		} catch ( e ) {}
		section.hidden = true;
	} );
}() );
