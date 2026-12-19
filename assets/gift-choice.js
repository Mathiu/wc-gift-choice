jQuery( function ( $ ) {
    'use strict';

    var settings = window.wgcGiftChoice || {};

    if ( ! settings.ajaxUrl ) {
        return;
    }

    var isBusy = false;

    function refreshPage() {
        if ( settings.isCheckout ) {
            $( document.body ).trigger( 'update_checkout', { update_shipping_method: false } );
        } else if ( settings.isCart ) {
            $( document.body ).trigger( 'wc_update_cart' );
        }
    }

    function setSelected( productId ) {
        $( '.wgc-gift-choice__item' ).each( function () {
            var $item = $( this );
            var isSelected = String( productId ) === $item.find( '.wgc-gift-choice__input' ).val();
            $item.toggleClass( 'is-selected', isSelected );
            $item.find( '.wgc-gift-choice__input' ).prop( 'checked', isSelected );
        } );
    }

    // Scroll the gift list horizontally so the chosen gift stays in view after AJAX reloads the markup.
    function focusSelectedGift() {
        $( '.wgc-gift-choice__list' ).each( function () {
            var list = this;
            var selected = list.querySelector( '.wgc-gift-choice__item.is-selected' );

            if ( ! selected ) {
                return;
            }

            var listRect = list.getBoundingClientRect();
            var itemRect = selected.getBoundingClientRect();
            var delta = 0;

            if ( itemRect.left < listRect.left ) {
                delta = itemRect.left - listRect.left;
            } else if ( itemRect.right > listRect.right ) {
                delta = itemRect.right - listRect.right;
            }

            if ( delta ) {
                list.scrollLeft += delta;
            }
        } );
    }

    // Fetch the current chooser and threshold notice markup and swap them into the page.
    function syncFromServer() {
        $.post( settings.chooserUrl, { nonce: settings.nonce } )
            .done( function ( response ) {
                if ( ! response || ! response.success || ! response.data ) {
                    return;
                }

                if ( typeof response.data.html === 'string' ) {
                    $( '.wgc-gift-choice-wrapper' ).replaceWith( response.data.html );
                    focusSelectedGift();
                }

                if ( typeof response.data.notice === 'string' ) {
                    $( '.wgc-threshold-notice-wrapper' ).replaceWith( response.data.notice );
                }
            } );
    }

    // Fires after cart.js has applied the AJAX cart update response (form + totals).
    $( document.body ).on( 'updated_wc_div', syncFromServer );

    // Shop and single product pages are commonly page-cached, so the notice they
    // render can be stale. Sync it with the live cart state once the page loads.
    if ( settings.isShop || settings.isProduct ) {
        syncFromServer();
    }

    // Keeps the chosen gift in view when checkout AJAX replaces the wrapper fragment.
    $( document.body ).on( 'updated_checkout', focusSelectedGift );

    $( document ).on( 'change', '.wgc-gift-choice__input', function () {
        if ( isBusy ) {
            return;
        }

        var $input = $( this );
        var productId = parseInt( $input.val(), 10 );

        isBusy = true;
        $( '.wgc-gift-choice' ).addClass( 'is-loading' );

        $.post( settings.ajaxUrl, {
            nonce: settings.nonce,
            product_id: productId
        } )
            .done( function ( response ) {
                if ( response && response.success ) {
                    setSelected( response.data.selected_gift_id );
                    refreshPage();
                } else {
                    var message = ( response && response.data && response.data.message ) ||
                        settings.i18n_error ||
                        'Something went wrong. Please try again.';
                    window.alert( message );
                    setSelected( 0 );
                }
            } )
            .fail( function () {
                window.alert( settings.i18n_error || 'Something went wrong. Please try again.' );
                setSelected( 0 );
            } )
            .always( function () {
                isBusy = false;
                $( '.wgc-gift-choice' ).removeClass( 'is-loading' );
            } );
    } );
} );
