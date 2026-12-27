/**
 * Measures what already sits at the bottom of the screen (announcement bar, cookie notice, chat
 * button), so that the bar and the button can stand above it.
 */
( function () {
	'use strict';

	var listeners = [];
	var queued = false;

	function fixedAncestor( node ) {
		while ( node && node !== document.body && node !== document.documentElement ) {
			if ( node.hasAttribute( 'data-megv-sa' ) ) {
				return null;
			}
			var position = window.getComputedStyle( node ).position;
			if ( 'fixed' === position || 'sticky' === position ) {
				return node;
			}
			node = node.parentElement;
		}
		return null;
	}

	/**
	 * Height that is taken at the bottom of the screen at the given horizontal positions.
	 *
	 * @param {number[]} xs Positions in pixels.
	 * @return {number} Pixels.
	 */
	function taken( xs ) {
		var height = document.documentElement.clientHeight;
		var offset = 0;

		// Several things can be stacked, so look again above what was found.
		for ( var round = 0; round < 4; round++ ) {
			var found = offset;
			xs.forEach( function ( x ) {
				var stack = document.elementsFromPoint( x, height - offset - 2 );
				for ( var i = 0; i < stack.length; i++ ) {
					if ( stack[ i ].closest( '[data-megv-sa]' ) ) {
						continue;
					}
					var box = fixedAncestor( stack[ i ] );
					if ( box ) {
						var rect = box.getBoundingClientRect();
						// Full screen layers (dialogs, menus) are not something to stand on.
						if ( rect.height > 0 && rect.height < height * 0.5 && rect.bottom >= height - offset - 4 ) {
							found = Math.max( found, Math.ceil( height - rect.top ) );
						}
					}
					// Only the topmost element at this point matters.
					break;
				}
			} );
			if ( found <= offset ) {
				break;
			}
			offset = found;
		}

		return Math.min( offset, Math.floor( height * 0.6 ) );
	}

	/**
	 * Top edge of a small fixed element that lies under a box, for example a chat button that
	 * floats a little above the bottom of the screen.
	 *
	 * @param {DOMRect} rect Box.
	 * @return {number|null} Pixels from the top of the screen.
	 */
	function under( rect ) {
		var height = document.documentElement.clientHeight;
		var points = [ [ rect.left + 4, rect.top + 4 ], [ rect.right - 4, rect.top + 4 ], [ rect.left + rect.width / 2, rect.top + rect.height / 2 ], [ rect.left + 4, rect.bottom - 4 ], [ rect.right - 4, rect.bottom - 4 ] ];
		var top = null;
		points.forEach( function ( point ) {
			var stack = document.elementsFromPoint( point[ 0 ], point[ 1 ] );
			for ( var i = 0; i < stack.length; i++ ) {
				if ( stack[ i ].closest( '[data-megv-sa]' ) ) {
					continue;
				}
				var box = fixedAncestor( stack[ i ] );
				var found = box ? box.getBoundingClientRect() : null;
				// Headers and full screen layers are left alone.
				if ( found && found.height < height * 0.5 && found.top > height * 0.4 ) {
					top = null === top ? found.top : Math.min( top, found.top );
				}
				break;
			}
		} );
		return top;
	}

	function run() {
		queued = false;
		listeners.forEach( function ( listener ) {
			listener();
		} );
	}

	function refresh() {
		if ( ! queued ) {
			queued = true;
			window.requestAnimationFrame( run );
		}
	}

	window.megvSaDock = {
		taken: taken,
		under: under,
		refresh: refresh,
		subscribe: function ( listener ) {
			listeners.push( listener );
			refresh();
		}
	};

	window.addEventListener( 'scroll', refresh, { passive: true } );
	window.addEventListener( 'resize', refresh );
	window.addEventListener( 'load', refresh );
	document.addEventListener( 'click', function () {
		window.setTimeout( refresh, 350 );
	} );
	// Notices that appear later.
	window.setTimeout( refresh, 1500 );
	window.setTimeout( refresh, 4000 );
}() );
