( function () {
	'use strict';
	if ( typeof IVBCClick === 'undefined' ) {
		return;
	}
	var nonce = '';

	// The nonce is fetched after load (not printed in the page), so cached pages stay valid.
	function loadNonce() {
		if ( ! window.fetch || ! document.querySelector( '.tmt-click-track' ) ) {
			return;
		}
		fetch( IVBCClick.ajaxUrl + '?action=ivbc_nonce', { credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( json && json.success && json.data ) {
					nonce = json.data.nonce || '';
				}
			} )
			.catch( function () {} );
	}
	if ( 'requestIdleCallback' in window ) {
		window.requestIdleCallback( loadNonce, { timeout: 3000 } );
	} else {
		window.setTimeout( loadNonce, 1500 );
	}

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( '.tmt-click-track' ) : null;
		if ( ! link || ! nonce ) {
			return;
		}
		var key = link.getAttribute( 'data-click-key' );
		if ( ! key ) {
			return;
		}
		var data = new FormData();
		data.append( 'action', 'ivbc_click' );
		data.append( 'nonce', nonce );
		data.append( 'key', key );
		data.append( 'url', link.href || '' );
		if ( navigator.sendBeacon ) {
			navigator.sendBeacon( IVBCClick.ajaxUrl, data );
		} else if ( window.fetch ) {
			fetch( IVBCClick.ajaxUrl, { method: 'POST', body: data, keepalive: true } );
		}
	} );
}() );
