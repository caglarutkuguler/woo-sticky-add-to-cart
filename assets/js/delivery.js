/**
 * A cached page may be older than the last cut-off time: show the line that holds now. Where some
 * variations are not shipped from stock, the line follows the chosen variation.
 */
( function () {
	'use strict';

	Array.prototype.forEach.call( document.querySelectorAll( '[data-megv-sa="delivery"]' ), function ( node ) {
		var lines;
		try {
			lines = JSON.parse( node.getAttribute( 'data-lines' ) );
		} catch ( e ) {
			return;
		}
		var now = Date.now() / 1000;
		var current = null;
		for ( var i = 0; i < lines.length; i++ ) {
			if ( now < lines[ i ][ 0 ] ) {
				current = lines[ i ][ 1 ];
				break;
			}
		}
		// Older than everything it knows: say nothing rather than show a past date.
		if ( null === current ) {
			node.hidden = true;
			return;
		}
		node.textContent = current;

		var without = node.getAttribute( 'data-without' );
		if ( ! without ) {
			node.hidden = false;
			return;
		}
		without = without.split( ',' );

		// The line stands inside or right after the product form.
		var form = node.closest( 'form' ) || node.previousElementSibling;
		if ( form && ! form.matches( 'form' ) ) {
			form = form.querySelector( 'form' );
		}
		if ( ! form ) {
			form = document.querySelector( 'form.variations_form, form.wp-block-add-to-cart-with-options' );
		}
		if ( ! form ) {
			return;
		}

		function sync() {
			var field = form.querySelector( 'input[name="variation_id"]' );
			var id = field ? field.value : '';
			// Nothing chosen: whether it ships is not known yet.
			var show = parseInt( id, 10 ) > 0 && -1 === without.indexOf( id );
			if ( node.hidden === show ) {
				node.hidden = ! show;
			}
		}

		var timer = 0;
		function later() {
			window.clearTimeout( timer );
			timer = window.setTimeout( sync, 60 );
		}
		form.addEventListener( 'change', later );
		form.addEventListener( 'click', later );
		form.addEventListener( 'keyup', later );
		if ( window.jQuery ) {
			window.jQuery( form ).on( 'found_variation reset_data hide_variation woocommerce_variation_has_changed', later );
		}
		new window.MutationObserver( later ).observe( form, { subtree: true, childList: true, attributes: true, attributeFilter: [ 'value' ] } );
		sync();
	} );
}() );
