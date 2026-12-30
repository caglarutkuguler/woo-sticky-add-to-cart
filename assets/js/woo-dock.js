/**
 * WooCommerce side of the common core in dock.js (window.MegStickyDock): what belongs to this
 * plugin, what on the product page is no obstacle, and where the back to top button stands. dock.js
 * is the same file in every MEG shop module and is not edited here.
 */
( function () {
	'use strict';

	var core = window.MegStickyDock;
	if ( ! core ) {
		return;
	}

	function productForm() {
		return document.querySelector( 'form.cart, form.wp-block-add-to-cart-with-options' );
	}

	// Width of the price as it is read: the hidden texts for screen readers do not count.
	function textWidth( element ) {
		var walker = document.createTreeWalker( element, 4 );
		var left = Infinity;
		var right = -Infinity;
		var node;
		while ( ( node = walker.nextNode() ) ) {
			if ( ! /\S/.test( node.nodeValue ) || node.parentNode.closest( '.screen-reader-text' ) ) {
				continue;
			}
			var range = document.createRange();
			range.selectNodeContents( node );
			var rects = range.getClientRects();
			for ( var i = 0; i < rects.length; i++ ) {
				left = Math.min( left, rects[ i ].left );
				right = Math.max( right, rects[ i ].right );
			}
		}
		return right > left ? Math.ceil( right - left ) : 0;
	}

	// What the bar has to keep when it is made narrower beside a corner button.
	function need( bar ) {
		var style = window.getComputedStyle( bar );
		var inner = bar.querySelector( '.megv-sa-bar__inner' );
		var gap = parseFloat( window.getComputedStyle( inner ).columnGap ) || 12;
		var picture = bar.querySelector( '.megv-sa-bar__image' );
		var price = bar.querySelector( '.megv-sa-bar__price' );
		return ( parseFloat( style.paddingLeft ) || 0 ) + ( parseFloat( style.paddingRight ) || 0 ) + gap
			+ ( picture && picture.offsetWidth ? picture.offsetWidth + gap : 0 )
			+ Math.max( 110, bar.querySelector( '.megv-sa-bar__button' ).offsetWidth )
			+ Math.max( 80, price ? textWidth( price ) : 0 );
	}

	var dock = core.create( {
		own: '[data-megv-sa]',
		parts: '.megv-sa-bar__button, .megv-sa-bar__name, .megv-sa-bar__price',
		page: productForm,
		need: need
	} );

	function dialogOpen() {
		try {
			return document.body.classList.contains( 'modal-open' ) || !! document.querySelector( 'dialog:modal' );
		} catch ( e ) {
			return false;
		}
	}

	// Pixels of the area of fixed elements that are beside or below the screen: a page that is too
	// wide on a touch screen. A visitor who zoomed in is not followed.
	function cut( full ) {
		var seen = window.visualViewport;
		var over = function ( pixels ) {
			return pixels > 0.5 ? Math.ceil( pixels ) : 0;
		};
		if ( ! seen || seen.scale >= 1.01 ) {
			return { left: 0, right: 0, bottom: 0 };
		}
		return {
			left: over( seen.offsetLeft - full.left ),
			right: over( full.right - seen.offsetLeft - seen.width ),
			bottom: over( full.bottom - seen.offsetTop - seen.height )
		};
	}

	/**
	 * Lifts a round button in a lower corner above whatever stands there. place() of the core is for
	 * the bar, so the button uses its pure geometry: the button may not be made narrower, so it can
	 * only go up.
	 *
	 * @param {HTMLElement} button Fixed button, shown; its CSS reads --megv-sa-top-offset.
	 * @param {number}      above  Height taken by the sticky bar.
	 * @return {boolean} false: there is no free place, the button has to stay away.
	 */
	function placeCorner( button, above ) {
		if ( dialogOpen() ) {
			return false;
		}
		button.style.setProperty( '--megv-sa-top-offset', '0px' );
		button.style.marginLeft = '0px';
		button.style.marginRight = '0px';

		var style = window.getComputedStyle( button );
		var rect = button.getBoundingClientRect();
		var own = parseFloat( style.bottom ) || 0;
		var full = {
			left: rect.left - ( parseFloat( style.left ) || 0 ),
			right: rect.right + ( parseFloat( style.right ) || 0 ),
			bottom: rect.bottom + own
		};
		var hidden = cut( full );
		button.style.marginLeft = hidden.left + 'px';
		button.style.marginRight = hidden.right + 'px';
		rect = button.getBoundingClientRect();

		var found = dock.survey();
		if ( found.covered ) {
			return false;
		}
		var height = document.documentElement.clientHeight;
		var box = { left: rect.left, right: rect.right, bottom: full.bottom };
		var size = { height: rect.height, need: rect.width };
		var spot = core.solve( found.rects, box, Math.max( above, hidden.bottom ) + own, { height: height }, function () {
			return size;
		}, { gap: 8, limit: 0.7, lift: 0.7 } );
		if ( ! spot ) {
			return false;
		}
		button.style.setProperty( '--megv-sa-top-offset', ( spot.offset - own ) + 'px' );

		rect = button.getBoundingClientRect();
		var at = document.elementFromPoint( rect.left + rect.width / 2, rect.top + rect.height / 2 );
		return ! at || button.contains( at );
	}

	window.megvSaDock = {
		place: dock.place,
		placeCorner: placeCorner,
		refresh: dock.refresh,
		subscribe: dock.subscribe
	};
}() );
