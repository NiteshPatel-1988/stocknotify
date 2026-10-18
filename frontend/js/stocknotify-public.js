/* global jQuery, stocknotifyPublic */
( function ( $ ) {
	'use strict';

	/**
	 * Show or hide a subscription form and keep its variation id in sync.
	 *
	 * @param {jQuery} $wrap       Form wrapper element.
	 * @param {boolean} show       Whether the form should be visible.
	 * @param {number} variationId Variation id to store on the form, or 0.
	 */
	function toggleForm( $wrap, show, variationId ) {
		if ( ! $wrap.length ) {
			return;
		}

		$wrap.find( '.stocknotify-variation-id' ).val( variationId || 0 );
		$wrap.find( '.stocknotify-message' ).removeClass( 'stocknotify-success stocknotify-error' ).text( '' );
		$wrap.toggleClass( 'stocknotify-hidden', ! show );
	}

	/**
	 * Find the subscription form belonging to a variations form.
	 *
	 * @param {jQuery} $variationsForm The .variations_form element.
	 * @return {jQuery}
	 */
	function findWrap( $variationsForm ) {
		var $wrap = $variationsForm.closest( '.summary, .product' ).find( '.stocknotify-form-wrap' ).first();

		// A form placed elsewhere with the block or shortcode: match it by product id.
		if ( ! $wrap.length ) {
			$wrap = $( '.stocknotify-form-wrap[data-product-id="' + parseInt( $variationsForm.data( 'product_id' ), 10 ) + '"]' ).first();
		}

		return $wrap;
	}

	$( document ).on( 'found_variation', '.variations_form', function ( event, variation ) {
		toggleForm( findWrap( $( this ) ), ! variation.is_in_stock, variation.variation_id );
	} );

	$( document ).on( 'reset_data hide_variation', '.variations_form', function () {
		toggleForm( findWrap( $( this ) ), false, 0 );
	} );

	// Enter in the email box must not submit WooCommerce's add-to-cart form.
	$( document ).on( 'keydown', '.stocknotify-email', function ( event ) {
		if ( 13 === event.which ) {
			event.preventDefault();
			$( this ).closest( '.stocknotify-form' ).find( '.stocknotify-submit' ).trigger( 'click' );
		}
	} );

	$( document ).on( 'click', '.stocknotify-submit', function ( event ) {
		event.preventDefault();

		var $form = $( this ).closest( '.stocknotify-form' );
		var $message = $form.find( '.stocknotify-message' );
		var $button = $form.find( '.stocknotify-submit' );
		var email = $form.find( '.stocknotify-email' ).val();
		var originalLabel = $button.text();

		$message.removeClass( 'stocknotify-success stocknotify-error' ).text( '' );

		if ( ! email ) {
			$message.addClass( 'stocknotify-error' ).text( stocknotifyPublic.i18n.emailRequired );
			return;
		}

		$button.prop( 'disabled', true ).text( stocknotifyPublic.i18n.submitting );

		$.post( stocknotifyPublic.ajaxUrl, {
			action: 'stocknotify_subscribe',
			nonce: $form.find( '.stocknotify-nonce' ).val(),
			product_id: $form.find( '.stocknotify-product-id' ).val(),
			variation_id: $form.find( '.stocknotify-variation-id' ).val(),
			email: email
		} ).done( function ( response ) {
			if ( response && response.success ) {
				$message.addClass( 'stocknotify-success' ).text( response.data.message );
				$form.find( '.stocknotify-email' ).val( '' );
			} else {
				var errorMessage = ( response && response.data && response.data.message ) || stocknotifyPublic.i18n.genericError;
				$message.addClass( 'stocknotify-error' ).text( errorMessage );
			}
		} ).fail( function () {
			$message.addClass( 'stocknotify-error' ).text( stocknotifyPublic.i18n.genericError );
		} ).always( function () {
			$button.prop( 'disabled', false ).text( originalLabel );
		} );
	} );
} )( jQuery );
