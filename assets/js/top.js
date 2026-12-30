( function () {
	'use strict';

	var button = document.querySelector( '[data-megv-sa="top"]' );
	var dock = window.megvSaDock;
	if ( ! button || ! dock ) {
		return;
	}

	var after = parseInt( button.getAttribute( 'data-after' ), 10 ) || 600;
	var circle = button.querySelector( 'circle' );

	function update() {
		var root = document.documentElement;
		var y = window.scrollY;
		var show = y > after;

		button.hidden = ! show;
		if ( ! show ) {
			return;
		}

		var bar = parseInt( root.style.getPropertyValue( '--megv-sa-bar-height' ), 10 ) || 0;
		if ( ! dock.placeCorner( button, bar ) ) {
			button.hidden = true;
			return;
		}

		if ( circle ) {
			var room = root.scrollHeight - root.clientHeight;
			var done = room > 0 ? Math.min( 1, y / room ) : 0;
			circle.style.strokeDashoffset = String( 100 - done * 100 );
		}
	}

	button.addEventListener( 'click', function () {
		var smooth = ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		window.scrollTo( { top: 0, behavior: smooth ? 'smooth' : 'auto' } );
		// Keyboard users continue from the start of the page.
		var had = document.body.getAttribute( 'tabindex' );
		document.body.setAttribute( 'tabindex', '-1' );
		document.body.focus( { preventScroll: true } );
		if ( null === had ) {
			document.body.removeAttribute( 'tabindex' );
		}
	} );

	dock.subscribe( update );
}() );
