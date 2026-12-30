( function () {
	'use strict';

	var bar = document.querySelector( '[data-megv-sa="bar"]' );
	var dock = window.megvSaDock;
	if ( ! bar || ! dock ) {
		return;
	}

	var button = bar.querySelector( '.megv-sa-bar__button' );
	var price = bar.querySelector( '.megv-sa-bar__price' );
	var basePrice = price ? price.innerHTML : '';
	var narrow = window.matchMedia( '(max-width: 782px)' );
	var touch = window.matchMedia( '(pointer: coarse)' );
	var typing = false;
	var spacer = null;

	function mainForm() {
		var forms = document.querySelectorAll( 'form.cart, form.wp-block-add-to-cart-with-options, .wp-block-add-to-cart-with-options form' );
		for ( var i = 0; i < forms.length; i++ ) {
			if ( ! forms[ i ].closest( '[data-megv-sa], .wc-block-mini-cart, .wc-block-product-template' ) && mainButton( forms[ i ] ) ) {
				return forms[ i ];
			}
		}
		return null;
	}

	function mainButton( form ) {
		return form.querySelector( '.single_add_to_cart_button' ) || form.querySelector( 'button[type="submit"]:not(.plus):not(.minus)' );
	}

	function productPrice() {
		var prices = document.querySelectorAll( '.wp-block-woocommerce-product-price .wc-block-components-product-price' );
		for ( var i = 0; i < prices.length; i++ ) {
			if ( ! prices[ i ].closest( '.wc-block-product-template, .wc-block-mini-cart, [data-megv-sa]' ) ) {
				return prices[ i ];
			}
		}
		return null;
	}

	// The first measurement of MEG Dimension Pricing or MEG Pack Calculator that is still missing
	// or wrong, or null. The server checks the same again when the product is added.
	function missing( form ) {
		var number = /^\s*(\d+([.,]\d*)?|[.,]\d+)\s*$/;
		var fields = form.querySelectorAll( '.megv-dp input[data-side], .megv-pc input[data-key]' );

		for ( var i = 0; i < fields.length; i++ ) {
			var field = fields[ i ];
			var waste = 'waste' === field.getAttribute( 'data-key' );
			var value = parseFloat( String( field.value ).replace( ',', '.' ) );

			// Fields of the input mode that is not selected.
			if ( field.closest( '[hidden]' ) ) {
				continue;
			}
			if ( waste && '' === field.value.trim() ) {
				continue;
			}
			if ( ! number.test( field.value ) || ! ( waste ? value >= 0 && value <= 100 : value > 0 && value <= 1000000 ) || ! field.checkValidity() ) {
				return field;
			}
		}

		// The pack calculator says so when more packs are needed than can be bought.
		var needed = form.querySelector( '.megv-pc__result:not([hidden]) span' );
		var quantity = form.querySelector( 'input[name="quantity"]' );
		if ( needed && quantity && parseFloat( quantity.max ) > 0 ) {
			var count = String( needed.textContent ).match( /(\d+)\D*$/ );
			if ( count && parseInt( count[ 1 ], 10 ) > parseFloat( quantity.max ) ) {
				return form.querySelector( '.megv-pc input[data-key]' );
			}
		}
		return null;
	}

	// Whether pressing the product button now would be a complete request.
	function ready( form ) {
		var main = mainButton( form );
		var type = bar.getAttribute( 'data-type' );

		if ( 'grouped' === type || missing( form ) ) {
			return false;
		}
		if ( main.disabled || 'true' === main.getAttribute( 'aria-disabled' ) || main.classList.contains( 'disabled' ) || main.classList.contains( 'is-disabled' ) ) {
			return false;
		}
		if ( 0 === type.indexOf( 'variable' ) ) {
			var variation = form.querySelector( 'input[name="variation_id"]' );
			if ( variation && ! ( parseInt( variation.value, 10 ) > 0 ) ) {
				return false;
			}
		}
		return 'function' !== typeof form.checkValidity || form.checkValidity();
	}

	function updateLabel( form ) {
		var text = bar.getAttribute( ready( form ) ? 'data-add' : 'data-choose' );
		if ( button.textContent !== text ) {
			button.textContent = text;
		}
		if ( price ) {
			// Follow the price of the chosen variation.
			var chosen = form.querySelector( '.woocommerce-variation-price .price' );
			var html = chosen && chosen.offsetParent ? chosen.innerHTML : basePrice;
			// The "Add to Cart + Options" block writes it into the price block of the product instead.
			if ( 0 === bar.getAttribute( 'data-type' ).indexOf( 'variable' ) && form.classList.contains( 'wp-block-add-to-cart-with-options' ) ) {
				var block = productPrice();
				html = block ? block.innerHTML : basePrice;
			}
			if ( price.innerHTML !== html ) {
				price.innerHTML = html;
			}
		}
	}

	function update() {
		var form = mainForm();
		var show = false;

		if ( form && ! typing && ( ! bar.classList.contains( 'megv-sa-bar--narrow' ) || narrow.matches ) ) {
			// Only after the visitor has scrolled past the product button.
			show = mainButton( form ).getBoundingClientRect().bottom < 0;
		}

		if ( show ) {
			updateLabel( form );
		}

		var offset = 0;
		var tall = 0;
		if ( show ) {
			// Lifted clear of everything else that floats; null when there is no free place or a
			// dialog is open, and the button of the product page remains.
			bar.hidden = false;
			var place = dock.place( bar );
			if ( null === place ) {
				show = false;
			} else {
				offset = place;
				tall = bar.offsetHeight;
			}
		}
		bar.hidden = ! show;

		var height = show ? tall + offset : 0;
		var previous = document.documentElement.style.getPropertyValue( '--megv-sa-bar-height' );
		if ( previous !== height + 'px' ) {
			document.documentElement.style.setProperty( '--megv-sa-bar-height', height + 'px' );
		}
		// Room below the footer so that the bar never covers the last lines of the page. Padding
		// that another plugin already added for its own bar is not added twice.
		if ( show ) {
			if ( ! spacer ) {
				spacer = document.createElement( 'div' );
				spacer.className = 'megv-sa-bar-spacer';
				spacer.setAttribute( 'data-megv-sa', 'spacer' );
				spacer.setAttribute( 'aria-hidden', 'true' );
				document.body.appendChild( spacer );
			}
			var padding = parseFloat( window.getComputedStyle( document.body ).paddingBottom ) || 0;
			var room = tall + Math.max( 0, offset - padding ) + 'px';
			if ( spacer.style.height !== room ) {
				spacer.style.height = room;
			}
		}
	}

	button.addEventListener( 'click', function () {
		var form = mainForm();
		if ( ! form ) {
			return;
		}
		if ( ready( form ) ) {
			mainButton( form ).click();
			return;
		}

		var fields = form.querySelectorAll( 'select, input:not([type="hidden"]):not([type="submit"]), textarea' );
		var target = missing( form );
		for ( var i = 0; ! target && i < fields.length; i++ ) {
			var field = fields[ i ];
			if ( field.offsetParent && ! field.disabled && ! field.classList.contains( 'qty' ) && ( ! field.value || ! field.checkValidity() ) ) {
				target = field;
				break;
			}
		}
		if ( ! target ) {
			target = form.querySelector( '[role="radio"], input[type="radio"], select, .megv-dp input, .megv-pc input' ) || mainButton( form );
		}
		var smooth = ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		target.scrollIntoView( { block: 'center', behavior: smooth ? 'smooth' : 'auto' } );
		target.focus( { preventScroll: true } );
	} );

	// Keep the bar out of the way of the on-screen keyboard.
	document.addEventListener( 'focusin', function ( event ) {
		typing = touch.matches && event.target.matches( 'input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"]), textarea' );
		dock.refresh();
	} );
	document.addEventListener( 'focusout', function () {
		typing = false;
		window.setTimeout( dock.refresh, 200 );
	} );
	document.addEventListener( 'input', function () {
		window.setTimeout( dock.refresh, 100 );
	} );
	document.addEventListener( 'change', function () {
		window.setTimeout( dock.refresh, 100 );
	} );

	dock.subscribe( update );
}() );
