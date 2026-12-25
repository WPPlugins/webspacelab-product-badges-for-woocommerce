/**
 * WebspaceLab Product Badges for WooCommerce - badge edit screen.
 */
( function ( $ ) {
	'use strict';

	function updatePreview() {
		var $preview = $( '#wslcb-preview' );
		if ( ! $preview.length ) {
			return;
		}

		var text = $( '#wslcb-text' ).val() || $( '#title' ).val() || $preview.data( 'fallback' );
		text = String( text ).replace( /\{discount\}/g, '25%' );

		$preview
			.text( text )
			.attr( 'class', 'wslcb-badge wslcb-shape-' + $( '#wslcb-shape' ).val() )
			.attr( 'style', '' )
			.css( {
				backgroundColor: $( '#wslcb-bg-color' ).val(),
				color: $( '#wslcb-text-color' ).val()
			} );

		// Let add-ons adjust the preview.
		$( document ).trigger( 'wslcb:preview', [ $preview ] );
	}

	function toggleRuleRows() {
		var rule = $( '#wslcb-rule' ).val();
		$( '.wslcb-rule-row' ).hide();
		$( '.wslcb-rule-row-' + rule ).show();
	}

	$( function () {
		$( '.wslcb-color-field' ).wpColorPicker( {
			change: function ( event, ui ) {
				$( event.target ).val( ui.color.toString() );
				updatePreview();
			},
			clear: function () {
				setTimeout( updatePreview, 0 );
			}
		} );

		$( '#wslcb-text, #title' ).on( 'input', updatePreview );
		$( '#wslcb-shape' ).on( 'change', updatePreview );
		$( '#wslcb-rule' ).on( 'change', toggleRuleRows );

		// Add-ons trigger this after changing their own fields.
		$( document ).on( 'wslcb:refresh-preview', updatePreview );

		toggleRuleRows();
		updatePreview();
	} );
}( jQuery ) );
