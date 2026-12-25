/**
 * WebspaceLab Product Badges for WooCommerce - places single product badges over the main gallery image.
 */
( function () {
	'use strict';

	function placeBadges() {
		var containers = document.querySelectorAll( '.wslcb-badges--overlay.wslcb-badges--single' );

		Array.prototype.forEach.call( containers, function ( el ) {
			var gallery = document.querySelector( '.woocommerce-product-gallery' );
			if ( ! gallery ) {
				return;
			}

			// After the slider starts, the main image sits in .flex-viewport.
			var target = gallery.querySelector( '.flex-viewport' ) || gallery;
			if ( el.parentNode !== target ) {
				target.appendChild( el );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', placeBadges );
	} else {
		placeBadges();
	}

	window.addEventListener( 'load', placeBadges );

	if ( window.jQuery ) {
		window.jQuery( document ).on( 'wc-product-gallery-after-init', placeBadges );
	}
}() );
